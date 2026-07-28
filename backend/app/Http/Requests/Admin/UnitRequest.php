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
            'POST' => $user->can(PermissionEnum::CREATE_USERS->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_USERS->value),
            default => true,
        };
    }

    public function rules(): array
    {
        $unitId = $this->route('unit');

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => [
                'nullable',
                Rule::in(UnitTypeEnum::values())
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],

            'prestation_ids' => ['nullable', 'array'],
            'prestation_ids.*' => ['required', 'integer', Rule::exists('prestations', 'id')],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'type' => 'type',
            'description' => 'description',
            'is_active' => 'actif',
            'prestation_ids' => 'prestations',
        ];
    }
}
