<?php

namespace Tests\Feature;

use Database\Seeders\MesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MesDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_mes_terbuka_tanpa_login_dengan_data_seeder(): void
    {
        $this->withoutVite();
        $this->seed(MesSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mes/Dashboard')
                ->has('machines', 4)
                ->where('machines.0.code', 'LINE-01')
                ->where('machines.1.status', 'QC_HOLD')
                ->where('machines.2.status', 'CHANGEOVER')
                ->where('kpi.actual_ton', 14.2)
                ->where('kpi.target_ton', 18)
                ->where('kpi.percent', 78.8)
                ->where('kpi.oee_percent', 84.2)
                ->has('lots', 3)
                ->where('lots.0.lot_number', 'FG-20261213-08')
                ->where('lots.0.qc_status', 'HOLD')
                ->where('lots.0.is_shippable', true)
                ->where('machines.1.barrel_temp', 222.3)
                ->has('controlActions', 2)
                ->where('controlActions.0.action_code', 'ACT-315')
                ->where('controlActions.0.status', 'ACKNOWLEDGED')
                ->has('auditLogs', 1)
                ->has('actionTypes', 6)
            );
    }

    public function test_admin_lama_tetap_butuh_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
