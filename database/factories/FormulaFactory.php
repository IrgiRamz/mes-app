<?php

namespace Database\Factories;

use App\Models\Formula;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Formula>
 */
class FormulaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'MB-'.strtoupper(fake()->unique()->lexify('????')).'-PE',
            'name' => fake()->colorName(),
            'color_rank' => fake()->numberBetween(1, 10),
            'delta_e_limit' => 1.5,
        ];
    }
}
