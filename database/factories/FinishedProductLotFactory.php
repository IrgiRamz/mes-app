<?php

namespace Database\Factories;

use App\Models\BatchOrder;
use App\Models\FinishedProductLot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinishedProductLot>
 */
class FinishedProductLotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lot_number' => 'FG-'.fake()->unique()->numerify('20261213-##'),
            'batch_order_id' => BatchOrder::factory(),
            'qc_status' => FinishedProductLot::QC_PASS,
            'is_shippable' => true,
        ];
    }

    public function onHold(): static
    {
        return $this->state(['qc_status' => FinishedProductLot::QC_HOLD, 'is_shippable' => false]);
    }
}
