<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicationCategoryResource extends JsonResource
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
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'parent' => $this->whenLoaded('parent', function () {
                return new MedicationCategoryResource($this->parent);
            }),
            'children' => $this->whenLoaded('children', function () {
                return MedicationCategoryResource::collection($this->children);
            }),
            'dcis' => $this->whenLoaded('dcis', function () {
                return MedicationDciResource::collection($this->dcis);
            }),
        ];
    }
}
