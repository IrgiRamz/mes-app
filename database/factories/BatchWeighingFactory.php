<?php

namespace Database\Factories;

use App\Models\BatchOrder;
use App\Models\BatchWeighing;
use App\Models\RawMaterialLot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BatchWeighing>
 */
class BatchWeighingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_order_id' => BatchOrder::factory(),
            'raw_material_lot_id' => RawMaterialLot::factory(),
            'actual_kg' => fake()->randomFloat(2, 100, 500),
        ];
    }
}
