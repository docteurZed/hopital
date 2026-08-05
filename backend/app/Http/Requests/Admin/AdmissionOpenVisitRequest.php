<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderPriorityEnum;
use App\Enums\OrderTypeEnum;
use App\Enums\PermissionEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmissionOpenVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::CREATE_VISITS->value)
            || (bool) $this->user()?->can(PermissionEnum::CASHIER_CREATE_VISITS->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'arrival_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'initial_orders' => ['nullable', 'array'],
            'initial_orders.*.destination_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'initial_orders.*.type' => ['required_with:initial_orders', Rule::in(OrderTypeEnum::values())],
            'initial_orders.*.priority' => ['nullable', Rule::in(OrderPriorityEnum::values())],
            'initial_orders.*.notes' => ['nullable', 'string'],
            'initial_orders.*.items' => ['required_with:initial_orders', 'array', 'min:1'],
            'initial_orders.*.items.*.prestation_unit_id' => ['required', 'integer', 'exists:prestation_units,id'],
            'initial_orders.*.items.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'initial_orders.*.items.*.notes' => ['nullable', 'string'],
        ];
    }
}
