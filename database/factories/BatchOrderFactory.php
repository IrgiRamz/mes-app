<?php

namespace Database\Factories;

use App\Models\BatchOrder;
use App\Models\Machine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BatchOrder>
 */
class BatchOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_order_no' => 'BO-'.fake()->unique()->numerify('####'),
            'machine_id' => Machine::factory(),
            'formula_code' => 'MB-WHITE-PE',
            'shift' => 'Shift 1',
            'target_kg' => 1500.0,
        ];
    }
}
