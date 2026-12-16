<?php

namespace Tests\Feature;

use Database\Seeders\MesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MesTraceabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MesSeeder::class);
    }

    public function test_backward_trace_dari_lot_produk_jadi(): void
    {
        $response = $this->getJson('/api/v1/traceability/lots/FG-20261213-08')
            ->assertOk()
            ->assertJsonPath('data.direction', 'BACKWARD')
            ->assertJsonPath('data.lot.lot_number', 'FG-20261213-08')
            ->assertJsonPath('data.lot.qc_status', 'HOLD')
            ->assertJsonPath('data.lot.is_shippable', true)
            ->assertJsonPath('data.lot.machine_code', 'LINE-02')
            ->assertJsonPath('data.lot.shift', 'Shift 1')
            ->assertJsonPath('data.lot.delta_e', 2.4)
            ->assertJsonCount(2, 'data.materials');

        $this->assertEqualsCanonicalizing(
            ['PIG-R122-09', 'RM-PE-8891'],
            collect($response->json('data.materials'))->pluck('lot_number')->all(),
        );
        $this->assertIsNumeric($response->json('data.query_ms'));
    }

    public function test_forward_trace_dari_lot_pigmen_menemukan_semua_lot_terdampak(): void
    {
        $response = $this->getJson('/api/v1/traceability/search?q=PIG-R122-09')
            ->assertOk()
            ->assertJsonPath('data.direction', 'FORWARD')
            ->assertJsonPath('data.material.material_type', 'PIGMENT')
            ->assertJsonCount(2, 'data.affected_lots')
            // Kedua lot masih boleh dikirim dan perlu di-HOLD.
            ->assertJsonPath('data.need_hold_count', 2);

        $this->assertEqualsCanonicalizing(
            ['FG-20261213-07', 'FG-20261213-08'],
            collect($response->json('data.affected_lots'))->pluck('lot_number')->all(),
        );
    }

    public function test_forward_trace_dari_lot_resin_hanya_satu_lot(): void
    {
        $this->getJson('/api/v1/traceability/search?q=RM-PE-8891')
            ->assertOk()
            ->assertJsonPath('data.direction', 'FORWARD')
            ->assertJsonCount(1, 'data.affected_lots')
            ->assertJsonPath('data.affected_lots.0.lot_number', 'FG-20261213-08')
            ->assertJsonPath('data.need_hold_count', 1);
    }

    public function test_pencarian_tidak_peka_huruf_besar_kecil_dan_spasi(): void
    {
        $this->getJson('/api/v1/traceability/search?q=%20fg-20261213-07%20')
            ->assertOk()
            ->assertJsonPath('data.lot.lot_number', 'FG-20261213-07');
    }

    public function test_lot_tidak_ditemukan_404(): void
    {
        $this->getJson('/api/v1/traceability/search?q=FG-TIDAK-ADA')
            ->assertNotFound()
            ->assertJsonPath('status', 'error');
    }

    public function test_kata_kunci_kosong_422(): void
    {
        $this->getJson('/api/v1/traceability/search')
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');
    }

    public function test_kueri_selesai_di_bawah_200_ms(): void
    {
        $this->assertLessThan(200, $this->getJson('/api/v1/traceability/lots/FG-20261213-08')->json('data.query_ms'));
        $this->assertLessThan(200, $this->getJson('/api/v1/traceability/lots/PIG-R122-09')->json('data.query_ms'));
    }
}
