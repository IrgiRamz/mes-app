<?php

namespace App\Models;

use Database\Factories\MachineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable([
    'code', 'name', 'formula_code', 'status', 'status_note', 'barrel_temp',
    'melt_pressure', 'output_rate_kgh', 'target_shift_kg', 'actual_shift_kg',
])]
class Machine extends Model
{
    /** @use HasFactory<MachineFactory> */
    use HasFactory;

    public const STATUS_RUN = 'RUN';

    public const STATUS_CHANGEOVER = 'CHANGEOVER';

    public const STATUS_QC_HOLD = 'QC_HOLD';

    public const STATUS_DOWN = 'DOWN';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'barrel_temp' => 'float',
            'melt_pressure' => 'float',
            'output_rate_kgh' => 'float',
            'target_shift_kg' => 'float',
            'actual_shift_kg' => 'float',
        ];
    }

    /**
     * OEE Shift 1 dari PPT (slide 12). Di prototipe berupa angka demo, bukan hasil hitung.
     */
    public const DEMO_OEE_PERCENT = 84.2;

    /**
     * Ringkasan KPI Shift 1: total output vs target (ton) dan persentasenya.
     *
     * @param  Collection<int, Machine>  $machines
     * @return array{actual_ton: float, target_ton: float, percent: float, oee_percent: float}
     */
    public static function shiftSummary(Collection $machines): array
    {
        $actualKg = (float) $machines->sum('actual_shift_kg');
        $targetKg = (float) $machines->sum('target_shift_kg');

        return [
            'actual_ton' => round($actualKg / 1000, 1),
            'target_ton' => round($targetKg / 1000, 1),
            // Dipotong (bukan dibulatkan) agar 14,2 / 18,0 Ton tampil 78,8% seperti di PPT.
            'percent' => $targetKg > 0 ? floor($actualKg / $targetKg * 1000) / 10 : 0.0,
            'oee_percent' => self::DEMO_OEE_PERCENT,
        ];
    }

    public function batchOrders(): HasMany
    {
        return $this->hasMany(BatchOrder::class);
    }
}
