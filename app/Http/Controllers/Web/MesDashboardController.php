<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AuditLogResource;
use App\Http\Resources\V1\ControlActionResource;
use App\Http\Resources\V1\FinishedProductLotResource;
use App\Http\Resources\V1\MachineResource;
use App\Models\AuditLog;
use App\Models\ControlAction;
use App\Models\FinishedProductLot;
use App\Models\Machine;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman utama MES Live Control (satu layar). Terbuka tanpa login (demo).
 */
class MesDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $machines = Machine::orderBy('code')->get();

        $lots = FinishedProductLot::with(['batchOrder.machine', 'qcInspection'])
            ->orderBy('lot_number', 'desc')
            ->get();

        $controlActions = ControlAction::orderByDesc('id')->limit(15)->get();

        $auditLogs = AuditLog::orderByDesc('id')->limit(20)->get();

        return Inertia::render('Mes/Dashboard', [
            'machines' => MachineResource::collection($machines)->resolve(),
            'kpi' => Machine::shiftSummary($machines),
            'lots' => FinishedProductLotResource::collection($lots)->resolve(),
            'controlActions' => ControlActionResource::collection($controlActions)->resolve(),
            'auditLogs' => AuditLogResource::collection($auditLogs)->resolve(),
            'actionTypes' => ControlAction::ACTION_TYPES,
            'quickChips' => ['FG-20261213-08', 'PIG-R122-09'],
        ]);
    }
}
