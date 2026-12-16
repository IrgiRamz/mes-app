<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\ControlActionAcknowledged;
use App\Events\ControlActionDispatched;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AuditLogResource;
use App\Http\Resources\V1\ControlActionResource;
use App\Http\Resources\V1\FinishedProductLotResource;
use App\Http\Resources\V1\MachineResource;
use App\Models\AuditLog;
use App\Models\ControlAction;
use App\Models\FinishedProductLot;
use App\Models\Machine;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Closed-loop control (slide 11): Direksi + PIN -> PENDING_ACK -> Supervisor ACKNOWLEDGE -> audit.
 *
 * Aplikasi tidak pernah menulis setpoint PLC. Semua aksi hanya instruksi kerja ke Supervisor.
 */
class ControlActionController extends Controller
{
    /** Akun demo pengirim perintah (dibuat MesSeeder). */
    public const DIREKSI_EMAIL = 'direksi@mes.test';

    /** Aksi yang wajib menunjuk satu lot produk jadi. */
    private const LOT_ACTIONS = ['HOLD_LOT', 'RELEASE_LOT', 'APPROVE_REWORK'];

    /**
     * POST /api/v1/control-actions
     */
    public function store(Request $request): JsonResponse
    {
        // 1. Validasi input.
        $data = $request->validate([
            'action_type' => ['required', Rule::in(array_keys(ControlAction::ACTION_TYPES))],
            'lot_number' => [
                Rule::requiredIf(in_array($request->input('action_type'), self::LOT_ACTIONS, true)),
                'nullable', 'string', 'exists:finished_product_lots,lot_number',
            ],
            'machine_code' => [
                Rule::requiredIf($request->input('action_type') === 'STOP_LINE'),
                'nullable', 'string', 'exists:machines,code',
            ],
            'target_reference' => ['nullable', 'required_without_all:lot_number,machine_code', 'string', 'max:150'],
            'instruction_note' => ['required', 'string', 'max:500'],
            'trigger_note' => ['nullable', 'string', 'max:150'],
            'pin' => ['required', 'digits:6'],
        ]);

        // 2. Validasi PIN 6 digit milik Direksi (disimpan ter-hash). PIN salah -> 422.
        $direksi = User::where('email', self::DIREKSI_EMAIL)->first();

        if (! $direksi || ! $direksi->control_pin_hash || ! Hash::check($data['pin'], $direksi->control_pin_hash)) {
            return ApiResponse::error('PIN tidak valid.', 422, ['pin' => ['PIN tidak valid.']]);
        }

        // 3. Satu transaksi atomik: kunci/buka lot, buat perintah PENDING_ACK, tulis audit.
        [$action, $audit, $lot, $machine] = DB::transaction(function () use ($data, $request) {
            $lot = null;
            $machine = null;
            $oldValues = null;
            $newValues = null;

            if (! empty($data['lot_number'])) {
                $lot = FinishedProductLot::with('batchOrder.machine', 'qcInspection')
                    ->where('lot_number', $data['lot_number'])
                    ->lockForUpdate()
                    ->firstOrFail();
                $machine = $lot->batchOrder->machine;
                $oldValues = ['qc_status' => $lot->qc_status, 'is_shippable' => $lot->is_shippable];

                if ($data['action_type'] === 'HOLD_LOT') {
                    $lot->update(['is_shippable' => false, 'qc_status' => FinishedProductLot::QC_HOLD]);

                    if ($machine->status !== Machine::STATUS_DOWN) {
                        $machine->update(['status' => Machine::STATUS_QC_HOLD, 'status_note' => 'Sampel ΔE '.($lot->qcInspection?->delta_e ?? '-')]);
                    }
                }

                if ($data['action_type'] === 'RELEASE_LOT') {
                    $lot->update(['is_shippable' => true, 'qc_status' => FinishedProductLot::QC_PASS]);

                    $stillOnHold = FinishedProductLot::where('qc_status', FinishedProductLot::QC_HOLD)
                        ->whereHas('batchOrder', fn ($query) => $query->where('machine_id', $machine->id))
                        ->exists();

                    if (! $stillOnHold && $machine->status === Machine::STATUS_QC_HOLD) {
                        $machine->update(['status' => Machine::STATUS_RUN, 'status_note' => null]);
                    }
                }

                $newValues = ['qc_status' => $lot->qc_status, 'is_shippable' => $lot->is_shippable];
            }

            // Stop Lini menunjuk satu mesin. Hanya instruksi: status mesin baru berubah saat Supervisor ACKNOWLEDGE.
            $stopMachine = $data['action_type'] === 'STOP_LINE'
                ? Machine::where('code', $data['machine_code'])->firstOrFail()
                : null;

            $targetReference = match (true) {
                $lot !== null => 'Lot #'.$lot->lot_number.' ('.$machine->code.')',
                $stopMachine !== null => $stopMachine->code.' ('.$stopMachine->name.')',
                default => $data['target_reference'],
            };

            $action = ControlAction::create([
                'action_code' => sprintf(
                    'ACT-%s-%02d',
                    now()->format('Ymd'),
                    ControlAction::where('action_code', 'like', 'ACT-'.now()->format('Ymd').'-%')->count() + 1,
                ),
                'action_type' => $data['action_type'],
                'target_reference' => $targetReference,
                'issued_by' => 'Direksi (Demo)',
                'instruction_note' => $data['instruction_note'],
                'trigger_note' => $data['trigger_note'] ?? null,
                'status' => ControlAction::STATUS_PENDING_ACK,
            ]);

            $audit = AuditLog::create([
                'actor_name' => 'Direksi (Demo)',
                'actor_role' => 'Manajemen',
                'event_type' => 'CONTROL_ACTION_ISSUED',
                'description' => $action->action_code.' '.$action->action_type.' → '.$targetReference.' (PIN valid, menunggu ACKNOWLEDGE).',
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $request->ip(),
            ]);

            return [$action, $audit, $lot, $machine];
        });

        // 4. Siarkan ke Supervisor. Toast GoWA hanya simulasi (non-blocking, slide 6).
        $payload = [
            'controlAction' => ControlActionResource::make($action)->resolve(),
            'auditLog' => AuditLogResource::make($audit)->resolve(),
            'lot' => $lot ? FinishedProductLotResource::make($lot->fresh(['batchOrder.machine', 'qcInspection']))->resolve() : null,
            'machine' => $machine ? MachineResource::make($machine->fresh())->resolve() : null,
        ];

        $this->broadcastSafely(new ControlActionDispatched(
            $payload['controlAction'],
            $payload['auditLog'],
            $payload['lot'],
            $payload['machine'],
            'Alert GoWA WhatsApp terkirim ke Supervisor Shift 1',
        ));

        return ApiResponse::success('Perintah resmi terkirim. Menunggu ACKNOWLEDGE Supervisor.', [
            ...$payload,
            'alert_message' => 'Alert GoWA WhatsApp terkirim ke Supervisor Shift 1',
        ], 201);
    }

    /**
     * POST /api/v1/control-actions/{controlAction}/acknowledge
     */
    public function acknowledge(Request $request, ControlAction $controlAction): JsonResponse
    {
        // 1. Hanya perintah PENDING_ACK yang boleh dikonfirmasi.
        if ($controlAction->status !== ControlAction::STATUS_PENDING_ACK) {
            return ApiResponse::error('Perintah ini sudah dikonfirmasi.', 409);
        }

        // 2. Tutup loop: isi nama Supervisor dan waktu, lalu tulis audit.
        [$audit, $machine] = DB::transaction(function () use ($controlAction, $request) {
            $controlAction->update([
                'status' => ControlAction::STATUS_ACKNOWLEDGED,
                'acknowledged_by' => 'Supervisor Shift 1',
                'acknowledged_at' => now(),
            ]);

            $oldValues = ['status' => ControlAction::STATUS_PENDING_ACK];
            $newValues = ['status' => ControlAction::STATUS_ACKNOWLEDGED];
            $machine = null;

            // Stop Lini: setelah Supervisor mengonfirmasi, lini dianggap dihentikan operator di lapangan.
            // Aplikasi tidak menulis ke PLC, hanya mencatat status lini yang dilaporkan.
            if ($controlAction->action_type === 'STOP_LINE' && preg_match('/LINE-\d{2}/', $controlAction->target_reference, $found)) {
                $machine = Machine::where('code', $found[0])->first();

                if ($machine) {
                    $oldValues['machine_status'] = $machine->status;
                    $machine->update([
                        'status' => Machine::STATUS_DOWN,
                        'status_note' => 'Dihentikan atas instruksi '.$controlAction->action_code,
                        'output_rate_kgh' => 0,
                    ]);
                    $newValues['machine_status'] = Machine::STATUS_DOWN;
                }
            }

            $audit = AuditLog::create([
                'actor_name' => 'Supervisor Shift 1',
                'actor_role' => 'Supervisor Produksi',
                'event_type' => 'CONTROL_ACTION_ACKNOWLEDGED',
                'description' => $controlAction->action_code.' dikonfirmasi (ACKNOWLEDGED) oleh Supervisor Shift 1.',
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $request->ip(),
            ]);

            return [$audit, $machine];
        });

        // 3. Siarkan agar layar Direksi ikut berubah.
        $payload = [
            'controlAction' => ControlActionResource::make($controlAction)->resolve(),
            'auditLog' => AuditLogResource::make($audit)->resolve(),
            'machine' => $machine ? MachineResource::make($machine->fresh())->resolve() : null,
        ];

        $this->broadcastSafely(new ControlActionAcknowledged($payload['controlAction'], $payload['auditLog'], $payload['machine']));

        return ApiResponse::success('Perintah dikonfirmasi. Loop kontrol tertutup.', $payload);
    }

    /**
     * Data sudah tersimpan. Kalau Reverb mati, request tidak boleh gagal.
     */
    private function broadcastSafely(object $event): void
    {
        try {
            broadcast($event);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
