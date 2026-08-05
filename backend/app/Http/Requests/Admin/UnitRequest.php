<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use App\Enums\UnitTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        return match ($this->method()) {
            'POST' => $user->can(PermissionEnum::CREATE_UNITS->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_UNITS->value),
            default => true,
        };
    }

    public function rules(): array
    {
        $unitId = $this->route('unit');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('units', 'code')->ignore($unitId)],
            'type' => [
                'nullable',
                Rule::in(UnitTypeEnum::values())
            ],
            'description' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:20'],
            'icon' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],

            'prestation_ids' => ['nullable', 'array'],
            'prestation_ids.*' => ['required', 'integer', Rule::exists('prestations', 'id')],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'code' => 'code',
            'type' => 'type',
            'description' => 'description',
            'color' => 'couleur',
            'icon' => 'icône',
            'is_active' => 'actif',
            'prestation_ids' => 'prestations',
        ];
    }
}
