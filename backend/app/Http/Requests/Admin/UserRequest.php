<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use App\Enums\UserGenderEnum;
use App\Enums\UserResponsibilityEnum;
use App\Enums\UserTitleEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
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

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $units = $this->input('units', []);
            $hasPrimary = collect($units)
                ->contains(fn ($unit) => (bool) ($unit['is_primary'] ?? false));

            if (!$hasPrimary) {
                $validator->errors()->add('units', 'Au moins une unité principale est requise.');
            }
        });
    }

    public function rules(): array
    {
        $userId = $this->route('user');

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($userId)
            ],
            'gender' => [
                'nullable',
                Rule::in(UserGenderEnum::values())
            ],
            'title' => [
                'nullable',
                Rule::in(UserTitleEnum::values())
            ],
            'birth_date' => ['nullable', 'date'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'profile_photo' => ['nullable', 'string', 'max:255'],
            'specialty' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],

            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')],

            'units' => ['required', 'array'],
            'units.*' => ['required', 'array'],
            'units.*.id' => ['nullable', 'exists:units,id'],
            'units.*.unit_id' => ['nullable', 'exists:units,id'],
            'units.*.responsibility' => ['nullable', Rule::in(UserResponsibilityEnum::values())],
            'units.*.is_primary' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'prénom',
            'last_name' => 'nom',
            'email' => 'adresse email',
            'gender' => 'sexe',
            'title' => 'titre',
            'birth_date' => 'date de naissance',
            'phone' => 'téléphone',
            'address' => 'adresse',
            'profile_photo' => 'photo de profil',
            'specialty' => 'spécialité',
            'is_active' => 'actif',
            'role' => 'rôle',
            'permissions' => 'permissions',
            'permissions.*' => 'permission',
            'units' => 'unités',
            'units.*.id' => 'identifiant de l’unité',
            'units.*.unit_id' => 'identifiant de l’unité',
            'units.*.responsibility' => 'responsabilité',
            'units.*.is_primary' => 'unité principale',
        ];
    }
}
