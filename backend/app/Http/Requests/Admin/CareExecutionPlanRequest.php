<?php

namespace App\Http\Requests\Admin;

use App\Enums\CareExecutionStatusEnum;
use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CareExecutionPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::CREATE_CARE->value);
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(CareExecutionStatusEnum::values())],
            'planned_at' => ['nullable', 'date'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
            'details' => ['nullable', 'string'],
            'patient_complaint' => ['nullable', 'string', 'max:2000'],
            'dose' => ['nullable', 'string', 'max:255'],
            'has_incident' => ['sometimes', 'boolean'],
            'incident_notes' => ['required_if:has_incident,true', 'nullable', 'string', 'max:2000'],
            'cancellation_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:500'],
            'clinical_values' => ['sometimes', 'array'],
            'clinical_values.*.field_id' => ['required', 'integer', 'exists:clinical_form_fields,id'],
            'clinical_values.*.value' => ['nullable'],
        ];
    }
}
