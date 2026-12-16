<?php

namespace Tests\Feature;

use App\Events\ControlActionAcknowledged;
use App\Events\ControlActionDispatched;
use App\Models\AuditLog;
use App\Models\ControlAction;
use App\Models\FinishedProductLot;
use App\Models\Machine;
use Database\Seeders\MesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MesControlActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MesSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'action_type' => 'HOLD_LOT',
            'lot_number' => 'FG-20261213-07',
            'instruction_note' => 'Tahan pengiriman lot ini.',
            'trigger_note' => 'Bahan baku PIG-R122-09 bermasalah',
            'pin' => '123456',
        ], $overrides);
    }

    public function test_pin_salah_ditolak_422_dan_tidak_mengubah_data(): void
    {
        Event::fake([ControlActionDispatched::class]);

        $this->postJson('/api/v1/control-actions', $this->payload(['pin' => '000000']))
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.pin.0', 'PIN tidak valid.');

        $lot = FinishedProductLot::where('lot_number', 'FG-20261213-07')->first();
        $this->assertTrue($lot->is_shippable);
        $this->assertSame(2, ControlAction::count());
        $this->assertSame(1, AuditLog::count());
        Event::assertNotDispatched(ControlActionDispatched::class);
    }

    public function test_pin_harus_6_digit_angka(): void
    {
        $this->postJson('/api/v1/control-actions', $this->payload(['pin' => '12ab']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('pin');
    }

    public function test_hold_lot_mengunci_lot_membuat_pending_ack_audit_dan_broadcast(): void
    {
        Event::fake([ControlActionDispatched::class]);

        $response = $this->postJson('/api/v1/control-actions', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.controlAction.status', 'PENDING_ACK')
            ->assertJsonPath('data.controlAction.action_type', 'HOLD_LOT')
            ->assertJsonPath('data.controlAction.target_reference', 'Lot #FG-20261213-07 (LINE-02)')
            ->assertJsonPath('data.lot.is_shippable', false)
            ->assertJsonPath('data.alert_message', 'Alert GoWA WhatsApp terkirim ke Supervisor Shift 1');

        $this->assertMatchesRegularExpression('/^ACT-\d{8}-\d{2}$/', $response->json('data.controlAction.action_code'));

        $lot = FinishedProductLot::where('lot_number', 'FG-20261213-07')->first();
        $this->assertFalse($lot->is_shippable);
        $this->assertSame('HOLD', $lot->qc_status);

        $this->assertDatabaseHas('audit_logs', ['event_type' => 'CONTROL_ACTION_ISSUED', 'actor_role' => 'Manajemen']);
        $this->assertSame(2, AuditLog::count());

        Event::assertDispatched(
            ControlActionDispatched::class,
            fn (ControlActionDispatched $event) => $event->alertMessage === 'Alert GoWA WhatsApp terkirim ke Supervisor Shift 1'
                && $event->controlAction['status'] === 'PENDING_ACK',
        );
    }

    public function test_release_lot_membuka_lot_dan_mesin_kembali_run(): void
    {
        $this->postJson('/api/v1/control-actions', $this->payload([
            'action_type' => 'RELEASE_LOT',
            'lot_number' => 'FG-20261213-08',
            'instruction_note' => 'Hasil verifikasi QC lolos.',
        ]))->assertCreated();

        $lot = FinishedProductLot::where('lot_number', 'FG-20261213-08')->first();
        $this->assertTrue($lot->is_shippable);
        $this->assertSame('PASS', $lot->qc_status);

        $this->assertSame('RUN', Machine::where('code', 'LINE-02')->value('status'));
    }

    public function test_aksi_tanpa_lot_membutuhkan_target_reference(): void
    {
        $this->postJson('/api/v1/control-actions', $this->payload(['action_type' => 'APPROVE_OVERTIME', 'lot_number' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('target_reference');

        $this->postJson('/api/v1/control-actions', $this->payload([
            'action_type' => 'APPROVE_OVERTIME',
            'lot_number' => null,
            'target_reference' => 'Lembur Line 1',
        ]))->assertCreated()->assertJsonPath('data.controlAction.target_reference', 'Lembur Line 1');
    }

    public function test_hold_lot_wajib_menyebut_lot_yang_ada(): void
    {
        $this->postJson('/api/v1/control-actions', $this->payload(['lot_number' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('lot_number');

        $this->postJson('/api/v1/control-actions', $this->payload(['lot_number' => 'FG-TIDAK-ADA']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('lot_number');
    }

    public function test_jenis_aksi_di_luar_daftar_ditolak(): void
    {
        $this->postJson('/api/v1/control-actions', $this->payload(['action_type' => 'UBAH_SETPOINT_PLC']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('action_type');
    }

    public function test_acknowledge_menutup_loop_dan_menulis_audit(): void
    {
        Event::fake([ControlActionAcknowledged::class]);

        $action = ControlAction::factory()->create();

        $this->postJson("/api/v1/control-actions/{$action->id}/acknowledge")
            ->assertOk()
            ->assertJsonPath('data.controlAction.status', 'ACKNOWLEDGED')
            ->assertJsonPath('data.controlAction.acknowledged_by', 'Supervisor Shift 1');

        $action->refresh();
        $this->assertSame('ACKNOWLEDGED', $action->status);
        $this->assertNotNull($action->acknowledged_at);

        $this->assertDatabaseHas('audit_logs', ['event_type' => 'CONTROL_ACTION_ACKNOWLEDGED', 'actor_role' => 'Supervisor Produksi']);
        Event::assertDispatched(ControlActionAcknowledged::class);
    }

    public function test_acknowledge_dua_kali_ditolak(): void
    {
        $action = ControlAction::factory()->create();

        $this->postJson("/api/v1/control-actions/{$action->id}/acknowledge")->assertOk();
        $this->postJson("/api/v1/control-actions/{$action->id}/acknowledge")
            ->assertStatus(409)
            ->assertJsonPath('status', 'error');

        // 1 dari seed (ACT-315) + 1 dari konfirmasi pertama. Konfirmasi kedua tidak menulis audit.
        $this->assertSame(2, AuditLog::where('event_type', 'CONTROL_ACTION_ACKNOWLEDGED')->count());
    }

    public function test_acknowledge_perintah_yang_tidak_ada_404(): void
    {
        $this->postJson('/api/v1/control-actions/9999/acknowledge')->assertNotFound();
    }

    public function test_masalah_1_hold_lot_08_mengunci_lot_yang_belum_terkunci(): void
    {
        $this->assertTrue(FinishedProductLot::where('lot_number', 'FG-20261213-08')->first()->is_shippable);

        $this->postJson('/api/v1/control-actions', $this->payload([
            'lot_number' => 'FG-20261213-08',
            'trigger_note' => 'Hasil Lab QC HOLD (ΔE = 2.4)',
        ]))->assertCreated()
            ->assertJsonPath('data.controlAction.target_reference', 'Lot #FG-20261213-08 (LINE-02)')
            ->assertJsonPath('data.lot.is_shippable', false);

        $this->assertFalse(FinishedProductLot::where('lot_number', 'FG-20261213-08')->first()->is_shippable);
        // Seed pertama hari ini: kode perintah dimulai dari urutan 01.
        $this->assertMatchesRegularExpression('/^ACT-\d{8}-01$/', ControlAction::latest('id')->value('action_code'));
    }

    public function test_masalah_2_stop_lini_wajib_menyebut_mesin(): void
    {
        $this->postJson('/api/v1/control-actions', $this->payload(['action_type' => 'STOP_LINE', 'lot_number' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('machine_code');

        $this->postJson('/api/v1/control-actions', $this->payload(['action_type' => 'STOP_LINE', 'lot_number' => null, 'machine_code' => 'LINE-99']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('machine_code');
    }

    public function test_stop_lini_hanya_instruksi_status_mesin_berubah_setelah_acknowledge(): void
    {
        Event::fake([ControlActionDispatched::class, ControlActionAcknowledged::class]);

        $response = $this->postJson('/api/v1/control-actions', $this->payload([
            'action_type' => 'STOP_LINE',
            'lot_number' => null,
            'machine_code' => 'LINE-02',
            'instruction_note' => 'Hentikan LINE-02 sementara, periksa zona pemanas.',
            'trigger_note' => 'Suhu barrel 222.3°C > 220°C',
        ]))->assertCreated()
            ->assertJsonPath('data.controlAction.target_reference', 'LINE-02 (Extruder PLC 2)')
            ->assertJsonPath('data.machine', null);

        // Belum di-ACK: mesin dan lot tidak tersentuh.
        $this->assertSame('QC_HOLD', Machine::where('code', 'LINE-02')->value('status'));
        $this->assertTrue(FinishedProductLot::where('lot_number', 'FG-20261213-08')->first()->is_shippable);

        $this->postJson('/api/v1/control-actions/'.$response->json('data.controlAction.id').'/acknowledge')
            ->assertOk()
            ->assertJsonPath('data.machine.status', 'DOWN')
            ->assertJsonPath('data.machine.output_rate_kgh', 0);

        $machine = Machine::where('code', 'LINE-02')->first();
        $this->assertSame('DOWN', $machine->status);
        $this->assertStringContainsString('ACT-', $machine->status_note);

        Event::assertDispatched(
            ControlActionAcknowledged::class,
            fn (ControlActionAcknowledged $event) => $event->machine['status'] === 'DOWN',
        );
    }

    public function test_hold_lot_tidak_menimpa_mesin_yang_sudah_down(): void
    {
        Machine::where('code', 'LINE-02')->update(['status' => Machine::STATUS_DOWN]);

        $this->postJson('/api/v1/control-actions', $this->payload(['lot_number' => 'FG-20261213-08']))->assertCreated();

        $this->assertSame('DOWN', Machine::where('code', 'LINE-02')->value('status'));
    }
}
