<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrestationResource extends JsonResource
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
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type?->value
                ?? $this->type,
            'module_type' => $this->module_type?->value ?? $this->module_type,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'has_price' => isset($this->has_price) ? (bool) $this->has_price : $this->hasAnyPrice(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'units' => UnitResource::collection(
                $this->whenLoaded('units')
            ),
            'unit_ids' => $this->whenLoaded(
                'units',
                fn() => $this->units
                    ->pluck('id')
                    ->all()
            ),
            'exam_parameters' => ExamParameterResource::collection($this->whenLoaded('examParameters')),
            'care_profile' => $this->whenLoaded('careCatalogProfile', fn () => [
                'category' => $this->careCatalogProfile?->category,
                'default_duration_days' => $this->careCatalogProfile?->default_duration_days,
                'default_frequency' => $this->careCatalogProfile?->default_frequency,
                'default_schedule_times' => $this->careCatalogProfile?->default_schedule_times ?? [],
                'default_instructions' => $this->careCatalogProfile?->default_instructions,
            ]),
        ];
    }
}
