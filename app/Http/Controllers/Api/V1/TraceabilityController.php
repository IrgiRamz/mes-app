<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FinishedProductLot;
use App\Models\RawMaterialLot;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Traceability genealogi lot 2 arah (slide 9):
 * - BACKWARD: nomor lot produk jadi -> mesin, shift, QC, dan semua lot bahan baku penyusunnya.
 * - FORWARD : nomor lot bahan baku -> semua lot produk jadi yang memakainya.
 */
class TraceabilityController extends Controller
{
    /**
     * GET /api/v1/traceability/lots/{lotNumber}  atau  GET /api/v1/traceability/search?q=
     */
    public function search(Request $request, ?string $lotNumber = null): JsonResponse
    {
        $startedAt = microtime(true);

        // 1. Ambil kata kunci dari path atau query string.
        $keyword = strtoupper(trim($lotNumber ?? (string) $request->query('q', '')));

        if ($keyword === '') {
            return ApiResponse::error('Masukkan nomor lot produk jadi atau bahan baku.', 422, ['q' => ['Nomor lot wajib diisi.']]);
        }

        // 2. Backward trace: cocokkan dengan lot produk jadi.
        $finishedLot = FinishedProductLot::with([
            'batchOrder.machine',
            'batchOrder.batchWeighings.rawMaterialLot',
            'qcInspection',
        ])->where('lot_number', $keyword)->first();

        if ($finishedLot) {
            $batchOrder = $finishedLot->batchOrder;

            return ApiResponse::success('Backward trace ditemukan.', [
                'direction' => 'BACKWARD',
                'query' => $keyword,
                'lot' => [
                    'lot_number' => $finishedLot->lot_number,
                    'qc_status' => $finishedLot->qc_status,
                    'is_shippable' => $finishedLot->is_shippable,
                    'machine_code' => $batchOrder->machine->code,
                    'machine_name' => $batchOrder->machine->name,
                    'shift' => $batchOrder->shift,
                    'batch_order_no' => $batchOrder->batch_order_no,
                    'formula_code' => $batchOrder->formula_code,
                    'delta_e' => $finishedLot->qcInspection?->delta_e,
                    'mfi' => $finishedLot->qcInspection?->mfi,
                    'delta_e_limit' => FinishedProductLot::DELTA_E_LIMIT,
                ],
                'materials' => $batchOrder->batchWeighings->map(fn ($weighing) => [
                    'lot_number' => $weighing->rawMaterialLot->lot_number,
                    'supplier_lot_no' => $weighing->rawMaterialLot->supplier_lot_no,
                    'material_type' => $weighing->rawMaterialLot->material_type,
                    'material_name' => $weighing->rawMaterialLot->material_name,
                    'actual_kg' => (float) $weighing->actual_kg,
                ])->values(),
                'query_ms' => $this->elapsedMs($startedAt),
            ]);
        }

        // 3. Forward trace: cocokkan dengan lot bahan baku, lalu cari semua lot jadi yang memakainya.
        $rawLot = RawMaterialLot::where('lot_number', $keyword)->first();

        if ($rawLot) {
            $affectedLots = FinishedProductLot::with(['batchOrder.machine', 'qcInspection'])
                ->whereHas('batchOrder.batchWeighings', fn ($query) => $query->where('raw_material_lot_id', $rawLot->id))
                ->orderBy('lot_number')
                ->get();

            return ApiResponse::success('Forward trace ditemukan.', [
                'direction' => 'FORWARD',
                'query' => $keyword,
                'material' => [
                    'lot_number' => $rawLot->lot_number,
                    'supplier_lot_no' => $rawLot->supplier_lot_no,
                    'material_type' => $rawLot->material_type,
                    'material_name' => $rawLot->material_name,
                ],
                'affected_lots' => $affectedLots->map(fn ($lot) => [
                    'lot_number' => $lot->lot_number,
                    'qc_status' => $lot->qc_status,
                    'is_shippable' => $lot->is_shippable,
                    'machine_code' => $lot->batchOrder->machine->code,
                    'shift' => $lot->batchOrder->shift,
                    'delta_e' => $lot->qcInspection?->delta_e,
                    'mfi' => $lot->qcInspection?->mfi,
                ])->values(),
                // Lot yang masih boleh dikirim dan perlu segera di-HOLD (slide 9).
                'need_hold_count' => $affectedLots->where('is_shippable', true)->count(),
                'query_ms' => $this->elapsedMs($startedAt),
            ]);
        }

        return ApiResponse::error('Nomor lot "'.$keyword.'" tidak ditemukan.', 404);
    }

    private function elapsedMs(float $startedAt): float
    {
        return round((microtime(true) - $startedAt) * 1000, 2);
    }
}
