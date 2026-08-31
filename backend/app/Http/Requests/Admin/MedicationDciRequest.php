<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicationDciRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::CREATE_MEDICATION_DCIS->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_MEDICATION_DCIS->value),
        };
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $dciId = $this->route('medication_dci');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('medication_dcis', 'name')->ignore($dciId),
            ],
            'medication_category_id' => [
                'required',
                'integer',
                Rule::exists('medication_categories', 'id')
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'medication_category_id' => 'catégorie de médicament',
        ];
    }
}
