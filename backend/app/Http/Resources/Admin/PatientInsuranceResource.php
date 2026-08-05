<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientInsuranceResource extends JsonResource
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
            'insurance_name' => $this->name,
            'reference' => $this->pivot?->reference,
            'is_primary' => (bool) ($this->pivot?->is_primary ?? false),
            'is_active' => (bool) ($this->pivot?->is_active ?? true),
            'valid_from' => $this->pivot?->valid_from,
            'valid_until' => $this->pivot?->valid_until,
        ];
    }
}
