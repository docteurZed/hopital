<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicationCategoryRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::CREATE_MEDICATION_CATEGORIES->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_MEDICATION_CATEGORIES->value),
        };
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $categoryId = $this->route('medication_category');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('medication_categories', 'name')->ignore($categoryId)
            ],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('medication_categories', 'id')->whereNot('id', $categoryId),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'classe',
            'parent_id' => 'classe parente',
        ];
    }
}
