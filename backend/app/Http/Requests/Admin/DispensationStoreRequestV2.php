<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class DispensationStoreRequestV2 extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::UPDATE_VISITS->value);
    }

    public function rules(): array
    {
        return [
            'dispensed_by' => ['nullable', 'integer', 'exists:users,id'],
            'dispensed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.prescription_item_id' => ['required', 'integer', 'exists:prescription_items,id'],
            'items.*.pharmacy_stock_id' => ['nullable', 'integer', 'exists:pharmacy_stocks,id'],
            'items.*.quantity_dispensed' => ['required', 'numeric', 'min:0.01'],
        ];
    }
}
