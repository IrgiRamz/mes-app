<?php

namespace Database\Factories;

use App\Models\ControlAction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ControlAction>
 */
class ControlActionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'action_code' => 'ACT-20261216-'.fake()->unique()->numerify('##'),
            'action_type' => 'HOLD_LOT',
            'target_reference' => 'Lot #FG-20261213-08 (LINE-02)',
            'issued_by' => 'Direksi (Demo)',
            'instruction_note' => 'Tahan pengiriman lot dan siapkan rework.',
            'trigger_note' => 'Hasil Lab QC HOLD (ΔE = 2.4)',
            'status' => ControlAction::STATUS_PENDING_ACK,
        ];
    }

    public function acknowledged(): static
    {
        return $this->state([
            'status' => ControlAction::STATUS_ACKNOWLEDGED,
            'acknowledged_by' => 'Supervisor Shift 1',
            'acknowledged_at' => now(),
        ]);
    }
}
