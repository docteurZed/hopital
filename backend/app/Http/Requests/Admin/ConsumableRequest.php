<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsumableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return match ($this->method()) {
            'POST' => (bool) $this->user()?->can(PermissionEnum::CREATE_CONSUMABLES->value),
            'PUT', 'PATCH' => (bool) $this->user()?->can(PermissionEnum::UPDATE_CONSUMABLES->value),
            default => false,
        };
    }

    public function rules(): array
    {
        $consumableId = $this->route('consumable')?->id;

        return [
            'code' => ['nullable', 'string', 'max:50', Rule::unique('consumables', 'code')->ignore($consumableId)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
            'stocks' => ['sometimes', 'array'],
            'stocks.*.unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'stocks.*.batch_number' => ['nullable', 'string', 'max:100'],
            'stocks.*.expiry_date' => ['nullable', 'date'],
            'stocks.*.quantity_on_hand' => ['required', 'numeric', 'min:0'],
            'stocks.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'stocks.*.unit_price' => ['required', 'numeric', 'min:0'],
            'stocks.*.received_at' => ['nullable', 'date'],
            'stocks.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
