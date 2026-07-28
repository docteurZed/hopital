<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrestationUnitPriceResource extends JsonResource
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
            'prestation_unit_id' => $this->prestation_unit_id,
            'insurance_id' => $this->insurance_id,
            'context' => $this->context,
            'price' => $this->price,
            'pbr' => $this->pbr,
            'coverage_type' => $this->coverage_type,
            'coverage_value' => $this->coverage_value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'prestation_unit' => new PrestationUnitResource(
                $this->whenLoaded('prestationUnit')
            ),
            'insurance' => new InsuranceResource(
                $this->whenLoaded('insurance')
            ),
        ];
    }
}
