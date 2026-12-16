<?php

namespace Database\Factories;

use App\Models\FinishedProductLot;
use App\Models\QcInspection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QcInspection>
 */
class QcInspectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'finished_product_lot_id' => FinishedProductLot::factory(),
            'delta_e' => 0.8,
            'mfi' => 2.1,
            'moisture' => 0.03,
            'dispersion' => 0.9,
        ];
    }
}
