<?php

namespace App\Http\Resources\V1;

use App\Models\FinishedProductLot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wajib memuat relasi batchOrder.machine dan qcInspection (lazy loading dilarang di non-production).
 *
 * @mixin FinishedProductLot
 */
class FinishedProductLotResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lot_number' => $this->lot_number,
            'qc_status' => $this->qc_status,
            'is_shippable' => $this->is_shippable,
            'batch_order_no' => $this->batchOrder->batch_order_no,
            'machine_code' => $this->batchOrder->machine->code,
            'formula_code' => $this->batchOrder->formula_code,
            'shift' => $this->batchOrder->shift,
            'delta_e' => $this->qcInspection?->delta_e,
            'mfi' => $this->qcInspection?->mfi,
            'delta_e_limit' => FinishedProductLot::DELTA_E_LIMIT,
        ];
    }
}
