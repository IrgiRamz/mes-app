<?php

namespace Database\Seeders;

use App\Http\Controllers\Api\V1\ControlActionController;
use App\Models\AuditLog;
use App\Models\BatchOrder;
use App\Models\BatchWeighing;
use App\Models\ControlAction;
use App\Models\FinishedProductLot;
use App\Models\Formula;
use App\Models\Machine;
use App\Models\QcInspection;
use App\Models\RawMaterialLot;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data demo prototipe MES, disamakan dengan PPT (slide 4, 9, 12, 13).
 * PIN demo Direksi: 123456.
 */
class MesSeeder extends Seeder
{
    /** 7 peran pengguna (slide 4). */
    private const ROLES = [
        'Manajemen', 'Kepala Produksi', 'Supervisor Produksi', 'Operator Produksi',
        'Analis QC', 'PPIC', 'Admin IT',
    ];

    public function run(): void
    {
        $this->seedRolesAndUsers();
        $this->seedFormulasAndMachines();
        $this->seedGenealogy();
        $this->seedControlActions();
    }

    private function seedRolesAndUsers(): void
    {
        foreach (self::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }

        $direksi = User::firstOrCreate(
            ['email' => ControlActionController::DIREKSI_EMAIL],
            ['name' => 'Direksi (Demo)', 'password' => Str::random(40)],
        );
        $direksi->forceFill(['control_pin_hash' => '123456'])->save();
        $direksi->syncRoles(['Manajemen']);

        $supervisor = User::firstOrCreate(
            ['email' => 'supervisor@mes.test'],
            ['name' => 'Supervisor Shift 1', 'password' => Str::random(40)],
        );
        $supervisor->syncRoles(['Supervisor Produksi']);
    }

    private function seedFormulasAndMachines(): void
    {
        $formulas = [
            ['MB-WHITE-PE', 'Masterbatch Putih PE', 1],
            ['MB-YELLOW-PE', 'Masterbatch Kuning PE', 2],
            ['MB-RED-PE402', 'Masterbatch Merah PE 402', 5],
            ['MB-BLUE-PE', 'Masterbatch Biru PE', 8],
            ['MB-BLACK-PE', 'Masterbatch Hitam PE', 10],
        ];

        foreach ($formulas as [$code, $name, $rank]) {
            Formula::updateOrCreate(['code' => $code], ['name' => $name, 'color_rank' => $rank, 'delta_e_limit' => 1.5]);
        }

        // Total aktual 14.200 kg dari target 18.000 kg = Shift 1: 14,2 / 18,0 Ton (slide 12).
        $machines = [
            ['LINE-01', 'Extruder PLC 1', 'MB-WHITE-PE', Machine::STATUS_RUN, 'Suhu 215°C (OK)', 215.0, 145.0, 420.0, 3600.0],
            ['LINE-02', 'Extruder PLC 2', 'MB-RED-PE402', Machine::STATUS_QC_HOLD, 'Sampel ΔE 2.4', 222.3, 146.0, 390.0, 3300.0],
            ['LINE-03', 'Extruder PLC 3', 'MB-BLUE-PE', Machine::STATUS_CHANGEOVER, 'Cuci Warna Kuning → Biru (18 mnt)', 214.0, 144.0, 0.0, 3500.0],
            ['LINE-04', 'Extruder PLC 4', 'MB-BLACK-PE', Machine::STATUS_RUN, null, 215.0, 145.0, 410.0, 3800.0],
        ];

        foreach ($machines as [$code, $name, $formula, $status, $note, $temp, $pressure, $rate, $actual]) {
            Machine::updateOrCreate(['code' => $code], [
                'name' => $name,
                'formula_code' => $formula,
                'status' => $status,
                'status_note' => $note,
                'barrel_temp' => $temp,
                'melt_pressure' => $pressure,
                'output_rate_kgh' => $rate,
                'target_shift_kg' => 4500.0,
                'actual_shift_kg' => $actual,
            ]);
        }
    }

    /**
     * 3 lot produk jadi. FG-20261213-08 hasil lab HOLD (ΔE 2,4) tetapi belum dikunci gudang (is_shippable true):
     * Direksi yang memutuskan lewat Hold Lot (slide 11 langkah 4). Lot ini memakai PIG-R122-09 dan RM-PE-8891 (slide 9).
     * FG-20261213-07 juga memakai PIG-R122-09 supaya forward trace menunjukkan lot lain yang terdampak.
     */
    private function seedGenealogy(): void
    {
        $rawLots = [
            ['RM-PE-8891', 'SUP-445120', 'RESIN', 'Resin LLDPE'],
            ['RM-PE-8890', 'SUP-445118', 'RESIN', 'Resin LLDPE'],
            ['RM-PE-8889', 'SUP-445101', 'RESIN', 'Resin LLDPE'],
            ['PIG-R122-09', 'SUP-PIG-7781', 'PIGMENT', 'Pigmen Merah R122'],
            ['PIG-W101-03', 'SUP-PIG-7702', 'PIGMENT', 'Pigmen Putih TiO2'],
        ];

        $raw = [];
        foreach ($rawLots as [$lot, $supplier, $type, $name]) {
            $raw[$lot] = RawMaterialLot::updateOrCreate(['lot_number' => $lot], [
                'supplier_lot_no' => $supplier,
                'material_type' => $type,
                'material_name' => $name,
            ]);
        }

        $machines = Machine::pluck('id', 'code');

        // [batch order, mesin, formula, shift, lot jadi, qc, shippable, ΔE, MFI, [bahan => kg]]
        $batches = [
            ['BO-1208', 'LINE-02', 'MB-RED-PE402', 'Shift 1', 'FG-20261213-08', 'HOLD', true, 2.4, 2.8, ['RM-PE-8891' => 450.50, 'PIG-R122-09' => 38.20]],
            ['BO-1207', 'LINE-02', 'MB-RED-PE402', 'Shift 3', 'FG-20261213-07', 'PASS', true, 0.9, 2.1, ['RM-PE-8890' => 448.00, 'PIG-R122-09' => 36.50]],
            ['BO-1206', 'LINE-01', 'MB-WHITE-PE', 'Shift 2', 'FG-20261213-06', 'PASS', true, 0.7, 2.0, ['RM-PE-8889' => 440.00, 'PIG-W101-03' => 52.00]],
        ];

        foreach ($batches as [$boNo, $line, $formula, $shift, $lotNo, $qc, $shippable, $deltaE, $mfi, $materials]) {
            $order = BatchOrder::updateOrCreate(['batch_order_no' => $boNo], [
                'machine_id' => $machines[$line],
                'formula_code' => $formula,
                'shift' => $shift,
                'target_kg' => 1500.0,
            ]);

            foreach ($materials as $rawLotNo => $kg) {
                BatchWeighing::updateOrCreate(
                    ['batch_order_id' => $order->id, 'raw_material_lot_id' => $raw[$rawLotNo]->id],
                    ['actual_kg' => $kg],
                );
            }

            $lot = FinishedProductLot::updateOrCreate(['lot_number' => $lotNo], [
                'batch_order_id' => $order->id,
                'qc_status' => $qc,
                'is_shippable' => $shippable,
            ]);

            QcInspection::updateOrCreate(['finished_product_lot_id' => $lot->id], [
                'delta_e' => $deltaE,
                'mfi' => $mfi,
                'moisture' => 0.04,
                'dispersion' => 1.0,
            ]);
        }
    }

    /**
     * 2 riwayat instruksi Supervisor (slide 13) + 1 baris audit awal. Tidak ada perintah yang menunggu:
     * Direksi yang memulai dengan menangani dua masalah terbuka (QC lot -08 dan suhu LINE-02).
     * Waktu dibuat relatif terhadap sekarang agar urutan daftar selalu masuk akal saat demo.
     */
    private function seedControlActions(): void
    {
        $now = now();

        // Urutan sisip dari yang terlama, supaya id terbesar = perintah terbaru.
        $actions = [
            [
                'ACT-311', 'APPROVE_OVERTIME', 'Lembur Line 1',
                'Setujui lembur Line 1 untuk mengejar target shift.',
                null, ControlAction::STATUS_ACKNOWLEDGED, $now->copy()->subMinutes(190), $now->copy()->subMinutes(200),
            ],
            [
                'ACT-315', 'PRIORITY_CHANGE', 'Batch Order #BO-1205',
                'Naikkan prioritas Batch Order #BO-1205.',
                null, ControlAction::STATUS_ACKNOWLEDGED, $now->copy()->subMinutes(115), $now->copy()->subMinutes(125),
            ],
        ];

        foreach ($actions as [$code, $type, $target, $note, $trigger, $status, $ackAt, $createdAt]) {
            $action = ControlAction::firstOrNew(['action_code' => $code]);
            $action->forceFill([
                'action_type' => $type,
                'target_reference' => $target,
                'issued_by' => 'Direksi (Demo)',
                'instruction_note' => $note,
                'trigger_note' => $trigger,
                'status' => $status,
                'acknowledged_by' => $ackAt ? 'Supervisor Shift 1' : null,
                'acknowledged_at' => $ackAt,
                'created_at' => $createdAt,
            ])->save();
        }

        $description = 'ACT-315 dikonfirmasi (ACKNOWLEDGED) oleh Supervisor Shift 1.';

        if (! AuditLog::where('description', $description)->exists()) {
            (new AuditLog)->forceFill([
                'actor_name' => 'Supervisor Shift 1',
                'actor_role' => 'Supervisor Produksi',
                'event_type' => 'CONTROL_ACTION_ACKNOWLEDGED',
                'description' => $description,
                'old_values' => ['status' => ControlAction::STATUS_PENDING_ACK],
                'new_values' => ['status' => ControlAction::STATUS_ACKNOWLEDGED],
                'ip_address' => '127.0.0.1',
                'created_at' => $now->copy()->subMinutes(115),
            ])->save();
        }
    }
}
