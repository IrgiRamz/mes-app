<?php

namespace Tests\Feature;

use App\Events\PlcTelemetryUpdated;
use App\Models\ControlAction;
use App\Models\Machine;
use Database\Seeders\MesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MesSimulatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MesSeeder::class);
    }

    public function test_satu_tick_memperbarui_mesin_run_dan_menyiarkan_telemetri(): void
    {
        Event::fake([PlcTelemetryUpdated::class]);

        $before = Machine::pluck('actual_shift_kg', 'code');

        $this->artisan('mes:simulate-plc', ['--once' => true])->assertSuccessful();

        $after = Machine::pluck('actual_shift_kg', 'code');

        // Hanya mesin RUN yang menambah output shift.
        $this->assertGreaterThan($before['LINE-01'], $after['LINE-01']);
        $this->assertGreaterThan($before['LINE-04'], $after['LINE-04']);
        $this->assertEquals($before['LINE-02'], $after['LINE-02']);
        $this->assertEquals($before['LINE-03'], $after['LINE-03']);

        $this->assertEquals(0, Machine::where('code', 'LINE-03')->value('output_rate_kgh'));

        foreach (Machine::all() as $machine) {
            $this->assertGreaterThanOrEqual(211.0, $machine->barrel_temp);
            $this->assertLessThanOrEqual(222.5, $machine->barrel_temp);
        }

        Event::assertDispatched(
            PlcTelemetryUpdated::class,
            fn (PlcTelemetryUpdated $event) => count($event->machines) === 4 && isset($event->kpi['percent']),
        );
    }

    public function test_line_02_menetap_panas_sampai_lini_dihentikan(): void
    {
        Event::fake([PlcTelemetryUpdated::class]);

        for ($i = 0; $i < 3; $i++) {
            $this->artisan('mes:simulate-plc', ['--once' => true])->assertSuccessful();

            $temperature = Machine::where('code', 'LINE-02')->value('barrel_temp');
            $this->assertGreaterThan(220.0, $temperature);
            $this->assertLessThanOrEqual(222.5, $temperature);
        }

        // Mesin lain tetap normal.
        $this->assertLessThanOrEqual(219.0, Machine::where('code', 'LINE-01')->value('barrel_temp'));
    }

    public function test_lini_down_mendingin_dan_output_nol(): void
    {
        Event::fake([PlcTelemetryUpdated::class]);

        Machine::where('code', 'LINE-02')->update(['status' => Machine::STATUS_DOWN, 'output_rate_kgh' => 0]);
        $before = Machine::where('code', 'LINE-02')->first();

        $this->artisan('mes:simulate-plc', ['--once' => true])->assertSuccessful();

        $after = Machine::where('code', 'LINE-02')->first();

        $this->assertLessThan($before->barrel_temp, $after->barrel_temp);
        $this->assertEquals(0, $after->output_rate_kgh);
        $this->assertEquals($before->actual_shift_kg, $after->actual_shift_kg);
    }

    public function test_lini_down_dipanaskan_lagi_setelah_jeda_dan_kembali_run_dari_data_plc(): void
    {
        Event::fake([PlcTelemetryUpdated::class]);

        Machine::where('code', 'LINE-02')->update(['status' => Machine::STATUS_DOWN, 'barrel_temp' => 190, 'melt_pressure' => 60, 'output_rate_kgh' => 0]);

        // Jeda 0 detik: operator langsung menyalakan lagi. 190 -> 198 -> 206 -> 214 (siap).
        for ($i = 0; $i < 2; $i++) {
            $this->artisan('mes:simulate-plc', ['--once' => true, '--restart-after' => 0])->assertSuccessful();
        }

        $machine = Machine::where('code', 'LINE-02')->first();
        $this->assertSame(Machine::STATUS_DOWN, $machine->status);
        $this->assertEquals(206.0, $machine->barrel_temp);
        $this->assertEquals(0, $machine->output_rate_kgh);

        $this->artisan('mes:simulate-plc', ['--once' => true, '--restart-after' => 0])->assertSuccessful();

        $machine = Machine::where('code', 'LINE-02')->first();
        $this->assertSame(Machine::STATUS_RUN, $machine->status);
        $this->assertSame('Kembali berjalan setelah perbaikan', $machine->status_note);
        $this->assertGreaterThan(0, $machine->output_rate_kgh);
    }

    public function test_lini_tidak_panas_lagi_setelah_stop_lini_dikonfirmasi(): void
    {
        Event::fake([PlcTelemetryUpdated::class]);

        ControlAction::factory()->acknowledged()->create([
            'action_type' => 'STOP_LINE',
            'target_reference' => 'LINE-02 (Extruder PLC 2)',
        ]);
        Machine::where('code', 'LINE-02')->update(['status' => Machine::STATUS_RUN]);

        $this->artisan('mes:simulate-plc', ['--once' => true])->assertSuccessful();

        $this->assertLessThanOrEqual(219.0, Machine::where('code', 'LINE-02')->value('barrel_temp'));
    }
}
