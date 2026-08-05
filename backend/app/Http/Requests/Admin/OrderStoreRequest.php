<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderPriorityEnum;
use App\Enums\OrderTypeEnum;
use App\Enums\PermissionEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::CREATE_VISITS->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'visit_id' => ['required', 'integer', 'exists:visits,id'],
            'parent_order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'source_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'destination_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'type' => ['required', Rule::in(OrderTypeEnum::values())],
            'priority' => ['nullable', Rule::in(OrderPriorityEnum::values())],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.prestation_unit_id' => ['required', 'integer', 'exists:prestation_units,id'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'items.*.notes' => ['nullable', 'string'],
        ];
    }
}
