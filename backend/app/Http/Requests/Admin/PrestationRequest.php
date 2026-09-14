<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use App\Enums\PrestationTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrestationRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::CREATE_PRESTATIONS->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_PRESTATIONS->value),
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
        return [
            'code' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('prestations', 'code')->ignore($this->route('prestation')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'type' => [
                'required',
                'string',
                Rule::in(PrestationTypeEnum::values())
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'care_profile' => ['nullable', 'array'],
            'care_profile.category' => ['nullable', 'string', 'max:100'],
            'care_profile.default_duration_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'care_profile.default_frequency' => ['nullable', 'string', 'max:100'],
            'care_profile.default_schedule_times' => ['nullable', 'array'],
            'care_profile.default_schedule_times.*' => ['date_format:H:i'],
            'care_profile.default_instructions' => ['nullable', 'string'],

            'unit_ids' => ['nullable', 'array'],
            'unit_ids.*' => ['required', 'integer', Rule::exists('units', 'id')],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'code',
            'name' => 'nom',
            'type' => 'type',
            'description' => 'description',
            'is_active' => 'actif',
            'unit_ids' => 'unités',
        ];
    }
}
