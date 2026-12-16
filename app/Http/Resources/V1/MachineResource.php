<?php

namespace App\Http\Resources\V1;

use App\Models\Machine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Machine */
class MachineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'formula_code' => $this->formula_code,
            'status' => $this->status,
            'status_note' => $this->status_note,
            'barrel_temp' => $this->barrel_temp,
            'melt_pressure' => $this->melt_pressure,
            'output_rate_kgh' => $this->output_rate_kgh,
            'target_shift_kg' => $this->target_shift_kg,
            'actual_shift_kg' => $this->actual_shift_kg,
            'progress_percent' => $this->target_shift_kg > 0
                ? round(min(100, $this->actual_shift_kg / $this->target_shift_kg * 100), 1)
                : 0,
        ];
    }
}
