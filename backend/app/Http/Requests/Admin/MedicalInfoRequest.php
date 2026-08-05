<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class MedicalInfoRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::CREATE_MEDICAL_INFOS->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_MEDICAL_INFOS->value),
            default => true,
        };
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $medicalInfoId = $this->route('medicalInfo');

        return [
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('medical_infos', 'code')->ignore($medicalInfoId),
            ],
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(['text', 'long_text', 'number', 'boolean', 'date', 'select', 'multi_select'])],
            'options' => ['nullable', 'required_if:type,select,multi_select', 'array', 'min:2'],
            'options.*' => ['string', 'max:255'],
            'group' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'code',
            'label' => 'libellé',
            'type' => 'type',
            'options' => 'options',
            'group' => 'groupe',
            'is_active' => 'statut',
        ];
    }
}
