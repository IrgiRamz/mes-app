<?php

namespace App\Models;

use Database\Factories\BatchWeighingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['batch_order_id', 'raw_material_lot_id', 'actual_kg'])]
class BatchWeighing extends Model
{
    /** @use HasFactory<BatchWeighingFactory> */
    use HasFactory;

    public function batchOrder(): BelongsTo
    {
        return $this->belongsTo(BatchOrder::class);
    }

    public function rawMaterialLot(): BelongsTo
    {
        return $this->belongsTo(RawMaterialLot::class);
    }
}
