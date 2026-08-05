<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class ConstanteRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::CREATE_CONSTANTES->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_CONSTANTES->value),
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
        $constanteId = $this->route('constante');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('constantes', 'code')->ignore($constanteId)
            ],
            'unit' => ['required', 'string', 'max:50'],
            'is_active' => ['required', 'boolean'],
            'description' => ['nullable', 'string'],

            'ranges' => ['nullable', 'array'],
            'ranges.*.id' => ['nullable', 'integer', Rule::exists('constante_ranges', 'id')],
            'ranges.*.gender' => ['nullable', Rule::in(['male', 'female', 'both'])],
            'ranges.*.period' => ['nullable', Rule::in(['postnatal', 'fetal'])],
            'ranges.*.min_age_days' => ['required', 'integer', 'min:0'],
            'ranges.*.max_age_days' => ['nullable', 'integer', 'gte:ranges.*.min_age_days'],
            'ranges.*.reference_type' => ['required', Rule::in(['range', 'value'])],
            'ranges.*.reference_min' => ['nullable', 'required_if:ranges.*.reference_type,range', 'numeric'],
            'ranges.*.reference_max' => ['nullable', 'required_if:ranges.*.reference_type,range', 'numeric', 'gte:ranges.*.reference_min'],
            'ranges.*.reference_value' => ['nullable', 'required_if:ranges.*.reference_type,value', 'numeric'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'code' => 'code',
            'unit' => 'unité',
            'is_active' => 'actif',
            'description' => 'description',
            'ranges' => 'plages de référence',
            'ranges.*.gender' => 'genre',
            'ranges.*.period' => 'période',
            'ranges.*.min_age_days' => 'âge minimum (jours)',
            'ranges.*.max_age_days' => 'âge maximum (jours)',
            'ranges.*.reference_type' => 'type de référence',
            'ranges.*.reference_min' => 'valeur de référence minimale',
            'ranges.*.reference_max' => 'valeur de référence maximale',
            'ranges.*.reference_value' => 'valeur de référence',
        ];
    }

    public function messages(): array
    {
        return [
            'ranges.*.min_age_days.gte' => 'L\'âge minimum doit être inférieur ou égal à l\'âge maximum.',
            'ranges.*.reference_max.gte' => 'La valeur de référence maximale doit être supérieure ou égale à la valeur de référence minimale.',
        ];
    }
}
