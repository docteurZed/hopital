<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class LaboratoryResultUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::CREATE_LABORATORY->value);
    }

    public function rules(): array
    {
        return [
            'conclusion' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.analyte_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.value' => ['nullable', 'string', 'max:255'],
            'items.*.unit' => ['nullable', 'string', 'max:50'],
            'items.*.normal_range' => ['nullable', 'string', 'max:255'],
            'items.*.reference_min' => ['nullable', 'numeric'],
            'items.*.reference_max' => ['nullable', 'numeric'],
            'items.*.reference_text' => ['nullable', 'string', 'max:1000'],
            'items.*.is_abnormal' => ['nullable', 'boolean'],
            'items.*.comment' => ['nullable', 'string'],
        ];
    }
}
