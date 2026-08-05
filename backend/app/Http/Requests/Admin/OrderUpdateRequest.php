<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderPriorityEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PermissionEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::UPDATE_VISITS->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'destination_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'priority' => ['nullable', Rule::in(OrderPriorityEnum::values())],
            'status' => ['nullable', Rule::in(OrderStatusEnum::values())],
            'notes' => ['nullable', 'string'],
        ];
    }
}
