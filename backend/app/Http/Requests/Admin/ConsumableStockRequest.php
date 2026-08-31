<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class ConsumableStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::MANAGE_CONSUMABLE_STOCK->value);
    }

    public function rules(): array
    {
        $rules = [
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'batch_number' => ['nullable', 'string', 'max:100'],
            'expiry_date' => ['nullable', 'date'],
            'quantity_on_hand' => ['nullable', 'numeric', 'min:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'received_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];

        if ($this->isMethod('post')) {
            $rules['consumable_id'] = ['required', 'integer', 'exists:consumables,id'];
        }

        return $rules;
    }
}
