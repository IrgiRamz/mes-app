<?php

namespace App\Http\Resources\V1;

use App\Models\ControlAction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ControlAction */
class ControlActionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action_code' => $this->action_code,
            'action_type' => $this->action_type,
            'action_label' => ControlAction::ACTION_TYPES[$this->action_type] ?? $this->action_type,
            'target_reference' => $this->target_reference,
            'issued_by' => $this->issued_by,
            'instruction_note' => $this->instruction_note,
            'trigger_note' => $this->trigger_note,
            'status' => $this->status,
            'acknowledged_by' => $this->acknowledged_by,
            'acknowledged_at' => $this->acknowledged_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
