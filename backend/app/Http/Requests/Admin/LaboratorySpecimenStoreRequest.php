<?php

namespace App\Http\Requests\Admin;

use App\Enums\LaboratorySpecimenStatusEnum;
use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaboratorySpecimenStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::CREATE_LABORATORY->value);
    }

    public function rules(): array
    {
        return [
            'visit_id' => ['required', 'integer', 'exists:visits,id'],
            'type' => ['nullable', 'string', 'max:100'],
            'container' => ['nullable', 'string', 'max:100'],
            'collected_by' => ['nullable', 'integer', 'exists:users,id'],
            'collected_at' => ['nullable', 'date'],
            'received_at' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(LaboratorySpecimenStatusEnum::values())],
            'notes' => ['nullable', 'string'],
            'order_item_ids' => ['required', 'array', 'min:1'],
            'order_item_ids.*' => ['required', 'integer', 'exists:order_items,id'],
        ];
    }
}
