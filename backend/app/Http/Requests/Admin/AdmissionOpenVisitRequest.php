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
        if (!$this->user()) return false;
        $orders = $this->input('initial_orders', []);
        if (!$orders) {
            return $this->user()->can(PermissionEnum::CREATE_VISITS->value)
                || $this->user()->can(PermissionEnum::CASHIER_CREATE_VISITS->value);
        }

        return collect($orders)->pluck('type')->every(
            fn (?string $type): bool => $this->user()->can($this->permissionForOrderType($type))
        );
    }

    private function permissionForOrderType(?string $type): string
    {
        return match ($type) {
            'CONSULTATION' => PermissionEnum::CREATE_CONSULTATIONS->value,
            'LAB' => PermissionEnum::CREATE_LABORATORY->value,
            'IMAGING' => PermissionEnum::CREATE_IMAGING->value,
            'CARE' => PermissionEnum::CREATE_CARE->value,
            'HOSPITALIZATION' => PermissionEnum::MANAGE_HOSPITALIZATIONS->value,
            default => PermissionEnum::CREATE_VISITS->value,
        };
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'episode_of_care_id' => ['nullable', 'integer', 'exists:episodes_of_care,id'],
            'encounter_type' => ['nullable', Rule::in(['initial', 'follow_up', 'referral', 'emergency'])],
            'follow_up_of_encounter_id' => ['nullable', 'integer', 'exists:encounters,id'],
            'arrival_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'initial_orders' => ['nullable', 'array'],
            'initial_orders.*.destination_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'initial_orders.*.type' => ['required_with:initial_orders', Rule::in(OrderTypeEnum::values())],
            'initial_orders.*.priority' => ['nullable', Rule::in(OrderPriorityEnum::values())],
            'initial_orders.*.notes' => ['nullable', 'string'],
            'initial_orders.*.items' => ['required_with:initial_orders', 'array', 'min:1'],
            'initial_orders.*.items.*.prestation_unit_id' => ['required', 'integer', 'exists:prestation_units,id'],
            'initial_orders.*.items.*.notes' => ['nullable', 'string'],
        ];
    }
}
