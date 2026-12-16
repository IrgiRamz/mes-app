<?php

namespace App\Models;

use Database\Factories\FinishedProductLotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['lot_number', 'batch_order_id', 'qc_status', 'is_shippable'])]
class FinishedProductLot extends Model
{
    /** @use HasFactory<FinishedProductLotFactory> */
    use HasFactory;

    public const QC_PASS = 'PASS';

    public const QC_HOLD = 'HOLD';

    /** Batas ΔE yang diizinkan (slide 12: ΔE 2.4 > 1.5). */
    public const DELTA_E_LIMIT = 1.5;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_shippable' => 'boolean'];
    }

    public function batchOrder(): BelongsTo
    {
        return $this->belongsTo(BatchOrder::class);
    }

    public function qcInspection(): HasOne
    {
        return $this->hasOne(QcInspection::class);
    }
}
