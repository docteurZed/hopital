<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class InsuranceRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::CREATE_INSURANCES->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_INSURANCES->value),
            'DELETE' => $user->can(PermissionEnum::DELETE_INSURANCES->value),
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
                Rule::unique('insurances', 'code')->ignore($this->route('insurance'))
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean', 'sometimes'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'code',
            'name' => 'nom',
            'phone' => 'téléphone',
            'email' => 'email',
            'address' => 'adresse',
            'is_active' => "statut d'activation",
        ];
    }
}
