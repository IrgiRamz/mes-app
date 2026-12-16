<?php

namespace App\Models;

use Database\Factories\QcInspectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['finished_product_lot_id', 'delta_e', 'mfi', 'moisture', 'dispersion'])]
class QcInspection extends Model
{
    /** @use HasFactory<QcInspectionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['delta_e' => 'float', 'mfi' => 'float'];
    }

    public function finishedProductLot(): BelongsTo
    {
        return $this->belongsTo(FinishedProductLot::class);
    }
}
