<?php

namespace App\Console\Commands;

use App\Events\PlcTelemetryUpdated;
use App\Http\Resources\V1\MachineResource;
use App\Models\ControlAction;
use App\Models\Machine;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Simulator 4 extruder PLC: memperbarui telemetri lalu menyiarkannya lewat Reverb.
 * Data berasal dari simulator, bukan PLC sungguhan (batas prototipe, PLAN.md 7.1).
 */
#[Signature('mes:simulate-plc {--interval=2 : Detik antar siaran} {--speed=15 : Faktor percepatan penambahan kg shift (agar progress bar terlihat bergerak)} {--restart-after=8 : Detik setelah mesin DOWN sampai operator "menyalakan" lagi (simulasi perbaikan di lapangan)} {--once : Jalankan satu siaran lalu berhenti}')]
#[Description('Simulasikan telemetri 4 extruder PLC dan siarkan ke channel factory.telemetry (Reverb).')]
class SimulatePlc extends Command
{
    /** Laju output nominal (kg/jam) per mesin yang sedang berproduksi. */
    private const NOMINAL_OUTPUT_KGH = ['LINE-01' => 420.0, 'LINE-02' => 390.0, 'LINE-04' => 410.0];

    private const NORMAL_TEMP = 215.0;

    private const NORMAL_PRESSURE = 145.0;

    /** LINE-02 yang panas berada di 221,0 sampai 222,5°C (batas peringatan UI 220°C). */
    private const OVERHEAT_MIN_TEMP = 221.0;

    /** Suhu barrel minimal agar PLC melaporkan mesin sudah berjalan lagi. */
    private const RESTART_READY_TEMP = 210.0;

    public const RECOVERED_NOTE = 'Kembali berjalan setelah perbaikan';

    public function handle(): int
    {
        $interval = max(1, (int) $this->option('interval'));
        $speed = max(1, (int) $this->option('speed'));
        $restartAfter = max(0, (int) $this->option('restart-after'));
        $broadcastFailed = false;

        /** @var array<string, int> $downSince Waktu (detik) saat simulator pertama melihat mesin DOWN. */
        $downSince = [];

        $this->info('Simulator PLC berjalan. Tekan Ctrl+C untuk berhenti.');

        while (true) {
            $machines = Machine::orderBy('code')->get();

            // 1. Perbarui nilai tiap mesin.
            foreach ($machines as $machine) {
                $isDown = $machine->status === Machine::STATUS_DOWN;
                $isProducing = in_array($machine->status, [Machine::STATUS_RUN, Machine::STATUS_QC_HOLD], true);

                $status = $machine->status;
                $statusNote = $machine->status_note;

                if ($isDown) {
                    $downSince[$machine->code] ??= time();
                    $isRestarting = time() - $downSince[$machine->code] >= $restartAfter;

                    if ($isRestarting) {
                        // Operator sudah menyalakan lagi: barrel dipanaskan bertahap menuju suhu kerja.
                        $temperature = min(self::NORMAL_TEMP, $machine->barrel_temp + 8);
                        $pressure = min(self::NORMAL_PRESSURE, $machine->melt_pressure + 12);
                        $outputRate = 0.0;
                        $statusNote = 'Dinyalakan kembali, sedang memanaskan';

                        if ($temperature >= self::RESTART_READY_TEMP) {
                            // PLC melaporkan suhu kerja tercapai: status ikut data PLC.
                            $status = Machine::STATUS_RUN;
                            $statusNote = self::RECOVERED_NOTE;
                            $outputRate = (self::NOMINAL_OUTPUT_KGH[$machine->code] ?? 410.0) + $this->jitter(6);
                            unset($downSince[$machine->code]);
                        }
                    } else {
                        // Lini sudah dihentikan di lapangan: mesin mendingin dan tekanan turun.
                        $temperature = max(150.0, $machine->barrel_temp - 6);
                        $pressure = max(20.0, $machine->melt_pressure - 10);
                        $outputRate = 0.0;
                    }
                } else {
                    // Kembali pelan ke nilai normal (215°C) lalu bergoyang ±1,5°C.
                    $temperature = self::NORMAL_TEMP + ($machine->barrel_temp - self::NORMAL_TEMP) * 0.6 + $this->jitter(1.5);
                    $temperature = max(211.0, min(219.0, $temperature));

                    // LINE-02 menetap panas (masalah proses) sampai ada instruksi Stop Lini yang dikonfirmasi.
                    if ($machine->code === 'LINE-02' && ! $this->hasAcknowledgedStopLine($machine->code)) {
                        $temperature = self::OVERHEAT_MIN_TEMP + mt_rand(0, 1500) / 1000;
                    }

                    $pressure = max(140.0, min(150.0, self::NORMAL_PRESSURE + ($machine->melt_pressure - self::NORMAL_PRESSURE) * 0.6 + $this->jitter(1.5)));
                    $outputRate = $isProducing ? (self::NOMINAL_OUTPUT_KGH[$machine->code] ?? 410.0) + $this->jitter(6) : 0.0;
                }

                $actualKg = $machine->actual_shift_kg;
                if ($machine->status === Machine::STATUS_RUN) {
                    $actualKg = min($machine->target_shift_kg, $actualKg + $outputRate / 3600 * $interval * $speed);
                }

                $machine->update([
                    'status' => $status,
                    'status_note' => $statusNote,
                    'barrel_temp' => round($temperature, 1),
                    'melt_pressure' => round($pressure, 1),
                    'output_rate_kgh' => round($outputRate, 1),
                    'actual_shift_kg' => round($actualKg, 1),
                ]);
            }

            // 2. Siarkan snapshot terbaru. Kalau Reverb mati, simulator tetap jalan.
            $machines = Machine::orderBy('code')->get();

            try {
                broadcast(new PlcTelemetryUpdated(
                    MachineResource::collection($machines)->resolve(),
                    Machine::shiftSummary($machines),
                ));
                $broadcastFailed = false;
                $this->line(now()->format('H:i:s').' siaran terkirim: '.$machines->map(fn (Machine $m) => $m->code.' '.number_format($m->barrel_temp, 1).'°C')->implode(' | '));
            } catch (Throwable $e) {
                if (! $broadcastFailed) {
                    $this->warn('Gagal menyiarkan (apakah `php artisan reverb:start` sudah jalan?): '.$e->getMessage());
                }
                $broadcastFailed = true;
            }

            if ($this->option('once')) {
                return self::SUCCESS;
            }

            sleep($interval);
        }
    }

    /**
     * Apakah lini ini pernah dihentikan lewat instruksi Stop Lini yang sudah dikonfirmasi.
     */
    private function hasAcknowledgedStopLine(string $machineCode): bool
    {
        return ControlAction::where('action_type', 'STOP_LINE')
            ->where('status', ControlAction::STATUS_ACKNOWLEDGED)
            ->where('target_reference', 'like', $machineCode.'%')
            ->exists();
    }

    /**
     * Angka acak antara -$range dan +$range.
     */
    private function jitter(float $range): float
    {
        return mt_rand(-1000, 1000) / 1000 * $range;
    }
}
