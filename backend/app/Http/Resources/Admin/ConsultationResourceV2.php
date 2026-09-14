<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultationResourceV2 extends JsonResource
{
    public function __construct(mixed $resource, private readonly array $abnormalFlags = [])
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_item_id' => $this->order_item_id,
            'encounter_id' => $this->encounter_id,
            'clinical_form_template_id' => $this->clinical_form_template_id,
            'doctor_id' => $this->doctor_id,
            'chief_complaint' => $this->chief_complaint,
            'history' => $this->history,
            'physical_exam' => $this->physical_exam,
            'diagnostic' => $this->diagnosis,
            'treatment_plan' => $this->treatment_plan,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'doctor' => new UserResource($this->whenLoaded('doctor')),
            'order_item' => new OrderItemResource($this->whenLoaded('orderItem')),
            'clinical_form_template' => $this->whenLoaded('clinicalFormTemplate', function () {
                return [
                    'id' => $this->clinicalFormTemplate?->id,
                    'name' => $this->clinicalFormTemplate?->name,
                    'sections' => $this->clinicalFormTemplate?->sections->map(fn ($section) => [
                        'id' => $section->id,
                        'label' => $section->label,
                        'description' => $section->description,
                        'fields' => $section->fields->map(fn ($field) => [
                            'id' => $field->id,
                            'field_key' => $field->field_key,
                            'label' => $field->label,
                            'field_type' => $field->field_type,
                            'unit' => $field->unit,
                            'options' => $field->options ?? [],
                            'is_required' => $field->is_required,
                        ]),
                    ]),
                ];
            }),
            'clinical_values' => $this->whenLoaded('clinicalValues', function () {
                return $this->clinicalValues->map(fn ($value) => [
                    'field_id' => $value->clinical_form_field_id,
                    'value' => match ($value->field?->field_type) {
                        'integer', 'decimal' => $value->value_decimal !== null ? (float) $value->value_decimal : null,
                        'boolean' => $value->value_boolean,
                        'date' => $value->value_date?->format('Y-m-d'),
                        'time' => $value->value_time?->format('H:i'),
                        'multiple_choice' => $value->value_json,
                        default => $value->value_text,
                    },
                ]);
            }),
            'constantes' => $this->whenLoaded('constantes', function () {
                return $this->constantes->map(function ($item) {
                    $flag = $this->abnormalFlags[$item->id] ?? null;

                    return [
                        'id' => $item->id,
                        'constante_id' => $item->constante_id,
                        'value' => $item->value,
                        'unit' => $item->constante?->unit,
                        'taken_at' => $item->created_at,
                        'comment' => $item->comment,
                        'abnormal' => $flag['abnormal'] ?? null,
                        'reference_min' => $flag['reference_min'] ?? null,
                        'reference_max' => $flag['reference_max'] ?? null,
                        'constante' => $item->relationLoaded('constante') ? [
                            'id' => $item->constante?->id,
                            'name' => $item->constante?->name,
                        ] : null,
                    ];
                });
            }),
            'medical_infos' => $this->whenLoaded('medicalInfos', function () {
                return $this->medicalInfos->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'medical_info_id' => $item->medical_info_id,
                        'value' => $item->value,
                        'comment' => $item->comment,
                        'medical_info' => $item->relationLoaded('medicalInfo') ? [
                            'id' => $item->medicalInfo?->id,
                            'label' => $item->medicalInfo?->label,
                        ] : null,
                    ];
                });
            }),
        ];
    }
}
