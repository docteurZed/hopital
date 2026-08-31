<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicationPriceResource extends JsonResource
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
            'medication_id' => $this->medication_id,
            'medication_packaging_id' => $this->medication_packaging_id,
            'insurance_id' => $this->insurance_id,
            'price' => $this->price,
            'pbr' => $this->pbr,
            'coverage_type' => $this->coverage_type,
            'coverage_value' => $this->coverage_value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'medication' => new MedicationResource($this->whenLoaded('medication')),
            'insurance' => new InsuranceResource($this->whenLoaded('insurance')),
        ];
    }
}
