<?php

namespace Database\Factories;

use App\Models\Machine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Machine>
 */
class MachineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'LINE-'.fake()->unique()->numerify('##'),
            'name' => 'Extruder PLC '.fake()->numberBetween(1, 9),
            'formula_code' => 'MB-WHITE-PE',
            'status' => Machine::STATUS_RUN,
            'status_note' => null,
            'barrel_temp' => 215.0,
            'melt_pressure' => 145.0,
            'output_rate_kgh' => 410.0,
            'target_shift_kg' => 4500.0,
            'actual_shift_kg' => 3000.0,
        ];
    }

    public function qcHold(): static
    {
        return $this->state(['status' => Machine::STATUS_QC_HOLD, 'formula_code' => 'MB-RED-PE402']);
    }
}
