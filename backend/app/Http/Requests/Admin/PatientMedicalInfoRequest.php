<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class PatientMedicalInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::UPDATE_PATIENTS->value);
    }

    public function rules(): array
    {
        return [
            'value' => ['nullable'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
