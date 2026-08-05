<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BillingGenerateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::UPDATE_VISITS->value);
    }

    public function rules(): array
    {
        return [
            'visit_id' => ['required', 'integer', 'exists:visits,id'],
            'context' => ['nullable', Rule::in(['unique', 'day', 'night', 'weekend', 'holiday'])],
            'notes' => ['nullable', 'string'],
        ];
    }
}
