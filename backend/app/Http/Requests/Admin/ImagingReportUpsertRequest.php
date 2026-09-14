<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class ImagingReportUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::CREATE_IMAGING->value);
    }

    public function rules(): array
    {
        return [
            'report' => ['nullable', 'string'],
            'conclusion' => ['nullable', 'string'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array'],
            'items.*.parameter_id' => ['nullable', 'integer'],
            'items.*.parameter_key' => ['required_with:items', 'string', 'max:255'],
            'items.*.parameter_label' => ['required_with:items', 'string', 'max:255'],
            'items.*.value' => ['nullable'],
            'items.*.unit' => ['nullable', 'string', 'max:100'],
        ];
    }
}
