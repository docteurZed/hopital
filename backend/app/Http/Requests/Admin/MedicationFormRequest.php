<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicationFormRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        return match ($this->method()) {
            'POST' => $user->can(PermissionEnum::CREATE_MEDICATION_FORMS->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_MEDICATION_FORMS->value),
        };
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $formId = $this->route('medication_form');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('medication_forms', 'name')->ignore($formId),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
        ];
    }
}
