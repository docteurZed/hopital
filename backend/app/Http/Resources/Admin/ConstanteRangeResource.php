<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConstanteRangeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'constante_id' => $this->constante_id,
            'gender' => $this->gender,
            'period' => $this->period,
            'min_age_days' => $this->min_age_days,
            'max_age_days' => $this->max_age_days,
            'reference_type' => $this->reference_type,
            'reference_min' => $this->reference_min,
            'reference_max' => $this->reference_max,
            'reference_value' => $this->reference_value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'constante' => new ConstanteResource($this->whenLoaded('constante')),
        ];
    }
}
