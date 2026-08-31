<?php

namespace App\Http\Requests\Admin;

use App\Enums\LaboratorySpecimenStatusEnum;
use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaboratorySpecimenStatusUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::CREATE_LABORATORY->value);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(LaboratorySpecimenStatusEnum::values())],
            'notes' => [Rule::requiredIf($this->input('status') === LaboratorySpecimenStatusEnum::REJECTED->value), 'nullable', 'string'],
        ];
    }
}