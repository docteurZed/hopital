<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrestationUnitResource extends JsonResource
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
            'prestation_id' => $this->prestation_id,
            'unit_id' => $this->unit_id,
            'validity' => $this->validity,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'prestation' => new PrestationResource(
                $this->whenLoaded('prestation')
            ),
            'unit' => new UnitResource(
                $this->whenLoaded('unit')
            ),
            'prices' => PrestationUnitPriceResource::collection(
                $this->whenLoaded('prices')
            ),
        ];
    }
}
