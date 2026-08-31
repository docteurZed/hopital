<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class CareExecutionCompleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::CREATE_CARE->value);
    }

    public function rules(): array
    {
        return [
            'dose' => ['nullable', 'string', 'max:255'],
            'details' => ['nullable', 'string'],
            'has_incident' => ['sometimes', 'boolean'],
            'incident_notes' => ['required_if:has_incident,true', 'nullable', 'string', 'max:2000'],
        ];
    }
}
