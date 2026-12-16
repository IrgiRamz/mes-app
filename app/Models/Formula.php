<?php

namespace App\Models;

use Database\Factories\FormulaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'color_rank', 'delta_e_limit'])]
class Formula extends Model
{
    /** @use HasFactory<FormulaFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['delta_e_limit' => 'decimal:2'];
    }
}
