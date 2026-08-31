<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BillingGenerateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::CREATE_BILLINGS->value);
    }

    public function rules(): array
    {
        return [
            'visit_id' => ['required', 'integer', 'exists:visits,id'],
            'insurance_id' => ['nullable', 'integer', 'exists:insurances,id'],
            'context' => ['nullable', Rule::in(['unique', 'day', 'night', 'weekend', 'holiday'])],
            'notes' => ['nullable', 'string'],
            'order_item_ids' => ['nullable', 'array', 'min:1'],
            'order_item_ids.*' => ['integer', 'exists:order_items,id'],
        ];
    }
}
