<?php

namespace App\Models;

use Database\Factories\BatchOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['batch_order_no', 'machine_id', 'formula_code', 'shift', 'target_kg'])]
class BatchOrder extends Model
{
    /** @use HasFactory<BatchOrderFactory> */
    use HasFactory;

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function batchWeighings(): HasMany
    {
        return $this->hasMany(BatchWeighing::class);
    }

    public function finishedProductLots(): HasMany
    {
        return $this->hasMany(FinishedProductLot::class);
    }
}
