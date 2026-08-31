<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicationPackagingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medication_id' => $this->medication_id,
            'name' => $this->name,
            'type' => $this->type,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'prices' => MedicationPriceResource::collection($this->whenLoaded('prices')),
        ];
    }
}
