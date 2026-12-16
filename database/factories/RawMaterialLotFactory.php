<?php

namespace Database\Factories;

use App\Models\RawMaterialLot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RawMaterialLot>
 */
class RawMaterialLotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lot_number' => 'RM-'.fake()->unique()->numerify('PE-####'),
            'supplier_lot_no' => 'SUP-'.fake()->numerify('######'),
            'material_type' => 'RESIN',
            'material_name' => 'Resin LLDPE',
        ];
    }

    public function pigment(): static
    {
        return $this->state(['material_type' => 'PIGMENT', 'material_name' => 'Pigmen Merah R122']);
    }
}
