<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicationResource extends JsonResource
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
            'medication_brand_id' => $this->medication_brand_id,
            'medication_dci_id' => $this->medication_dci_id,
            'medication_form_id' => $this->medication_form_id,
            'medication_route_id' => $this->medication_route_id,
            'code' => $this->code,
            'dose' => $this->dose,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'brand' => new MedicationBrandResource($this->whenLoaded('brand')),
            'dci' => new MedicationDciResource($this->whenLoaded('dci')),
            'form' => new MedicationFormResource($this->whenLoaded('form')),
            'route' => new MedicationRouteResource($this->whenLoaded('route')),
            'packagings' => MedicationPackagingResource::collection($this->whenLoaded('packagings')),
            'prices' => MedicationPriceResource::collection($this->whenLoaded('prices')),
        ];
    }
}
