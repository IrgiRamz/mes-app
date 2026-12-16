<?php

namespace App\Models;

use Database\Factories\RawMaterialLotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['lot_number', 'supplier_lot_no', 'material_type', 'material_name'])]
class RawMaterialLot extends Model
{
    /** @use HasFactory<RawMaterialLotFactory> */
    use HasFactory;

    public function batchWeighings(): HasMany
    {
        return $this->hasMany(BatchWeighing::class);
    }
}
