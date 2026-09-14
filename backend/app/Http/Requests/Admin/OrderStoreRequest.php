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
        if (!$this->user()) return false;

        return $this->user()->can(match ($this->input('type')) {
            OrderTypeEnum::CONSULTATION->value => PermissionEnum::CREATE_CONSULTATIONS->value,
            OrderTypeEnum::LAB->value => PermissionEnum::CREATE_LABORATORY->value,
            OrderTypeEnum::IMAGING->value => PermissionEnum::CREATE_IMAGING->value,
            OrderTypeEnum::CARE->value => PermissionEnum::CREATE_CARE->value,
            OrderTypeEnum::HOSPITALIZATION->value => PermissionEnum::MANAGE_HOSPITALIZATIONS->value,
            default => PermissionEnum::CREATE_VISITS->value,
        });
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'visit_id' => ['required', 'integer', 'exists:visits,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'type' => ['nullable', Rule::in(OrderTypeEnum::values())],
            'priority' => ['nullable', Rule::in(OrderPriorityEnum::values())],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.prestation_unit_id' => ['required', 'integer', 'exists:prestation_units,id'],
            'items.*.notes' => ['nullable', 'string'],
        ];
    }

    public function attributeNames(): array
    {
        return [
            'visit_id' => 'visite',
            'unit_id' => 'unité',
            'type' => 'type',
            'priority' => 'priorité',
            'notes' => 'notes',
            'items' => 'élément',
            'items.*.prestation_unit_id' => 'prestation',
            'items.*.notes' => 'notes sur les éléments',
        ];
    }
}
