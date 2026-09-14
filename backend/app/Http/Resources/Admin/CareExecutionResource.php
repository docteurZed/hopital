<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CareExecutionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_item_id' => $this->order_item_id,
            'clinical_form_template_id' => $this->clinical_form_template_id,
            'care_plan' => $this->when($this->relationLoaded('orderItem') && $this->orderItem?->relationLoaded('carePlan'), function () {
                $plan = $this->orderItem?->carePlan;
                return $plan ? [
                    'title' => $plan->title,
                    'medication_source' => $plan->medication_source,
                    'medication_name' => $plan->medication_name,
                    'medication' => $plan->medication ? ['id' => $plan->medication->id, 'name' => $plan->medication->name ?? $plan->medication->brand?->name ?? $plan->medication->dci?->name] : null,
                    'frequency' => $plan->frequency,
                    'instructions' => $plan->instructions,
                    'occurrences' => $plan->occurrences->map(fn ($occurrence) => ['scheduled_at' => $occurrence->scheduled_at, 'time_label' => $occurrence->time_label, 'dose' => $occurrence->dose, 'instructions' => $occurrence->instructions]),
                ] : null;
            }),
            'provider_id' => $this->provider_id,
            'status' => $this->status?->value ?? $this->status,
            'planned_at' => $this->planned_at,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'details' => $this->details,
            'patient_complaint' => $this->patient_complaint,
            'dose' => $this->dose,
            'has_incident' => (bool) $this->has_incident,
            'incident_notes' => $this->incident_notes,
            'cancelled_at' => $this->cancelled_at,
            'cancellation_reason' => $this->cancellation_reason,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'clinical_form_template' => $this->whenLoaded('clinicalFormTemplate', fn () => new ClinicalFormTemplateResource($this->clinicalFormTemplate)),
            'clinical_values' => $this->whenLoaded('clinicalValues', fn () => $this->clinicalValues->map(function ($value) {
                $field = $value->field;
                $typedValue = match ($field?->field_type) {
                    'integer', 'decimal' => $value->value_decimal,
                    'boolean' => $value->value_boolean,
                    'date' => $value->value_date?->format('Y-m-d'),
                    'time' => $value->value_time?->format('H:i'),
                    'multiple_choice' => $value->value_json,
                    default => $value->value_text,
                };
                return ['field_id' => $value->clinical_form_field_id, 'value' => $typedValue];
            })),
            'provider' => new UserResource($this->whenLoaded('provider')),
            'cancelled_by' => new UserResource($this->whenLoaded('cancelledBy')),
            'order_item' => new OrderItemResource($this->whenLoaded('orderItem')),
        ];
    }
}
