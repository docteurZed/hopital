<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicalFormTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'unit_id' => $this->unit_id,
            'prestation_unit_id' => $this->prestation_unit_id,
            'module_type' => $this->module_type?->value ?? $this->module_type,
            'name' => $this->name,
            'status' => $this->status,
            'description' => $this->description,
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'sections' => $this->whenLoaded('sections', fn () => $this->sections->map(fn ($section) => [
                'id' => $section->id,
                'label' => $section->label,
                'description' => $section->description,
                'sort_order' => $section->sort_order,
                'fields' => $section->fields->map(fn ($field) => [
                    'id' => $field->id,
                    'field_key' => $field->field_key,
                    'label' => $field->label,
                    'field_type' => $field->field_type,
                    'unit' => $field->unit,
                    'options' => $field->options ?? [],
                    'is_required' => $field->is_required,
                    'sort_order' => $field->sort_order,
                ]),
            ])),
        ];
    }
}
