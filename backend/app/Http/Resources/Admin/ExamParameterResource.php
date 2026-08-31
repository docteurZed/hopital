<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamParameterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'prestation_id' => $this->prestation_id, 'field_key' => $this->field_key,
            'label' => $this->label, 'field_type' => $this->field_type, 'options' => $this->options ?? [],
            'unit' => $this->unit, 'reference_min' => $this->reference_min !== null ? (float) $this->reference_min : null,
            'reference_max' => $this->reference_max !== null ? (float) $this->reference_max : null,
            'is_required' => $this->is_required, 'sort_order' => $this->sort_order,
            'ranges' => $this->whenLoaded('ranges', fn () => $this->ranges->map(fn ($range) => [
                'id' => $range->id, 'gender' => $range->gender, 'min_age_days' => $range->min_age_days,
                'max_age_days' => $range->max_age_days, 'reference_min' => $range->reference_min !== null ? (float) $range->reference_min : null,
                'reference_max' => $range->reference_max !== null ? (float) $range->reference_max : null,
                'reference_text' => $range->reference_text,
            ])),
        ];
    }
}