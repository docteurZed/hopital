<?php

namespace App\Http\Requests\Admin;
use App\Enums\PermissionEnum;
use App\Enums\UserGenderEnum;
use App\Enums\MaritalStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::CREATE_PATIENTS->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_PATIENTS->value),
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
            'gender' => ['required', 'string', Rule::in(UserGenderEnum::values())],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'uncertain_birth_date' => ['boolean'],
            'estimated_age' => ['nullable', 'integer', 'min:0'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'profession' => ['nullable', 'string', 'max:255'],
            'marital_status' => ['nullable', 'string', Rule::in(MaritalStatusEnum::values())],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:255'],

            'insurances' => ['nullable', 'array'],
            'insurances.*.id' => ['required', 'integer', 'exists:insurances,id'],
            'insurances.*.reference' => ['nullable', 'string', 'max:255'],
            'insurances.*.is_primary' => ['nullable', 'boolean'],
            'insurances.*.is_active' => ['nullable', 'boolean'],
            'insurances.*.valid_from' => ['nullable', 'date'],
            'insurances.*.valid_until' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'gender' => 'genre',
            'first_name' => 'prénom',
            'last_name' => 'nom',
            'birth_date' => 'date de naissance',
            'uncertain_birth_date' => 'date de naissance incertaine',
            'estimated_age' => 'âge estimé',
            'phone' => 'téléphone',
            'email' => 'email',
            'address' => 'adresse',
            'profession' => 'profession',
            'marital_status' => 'statut matrimonial',
            'emergency_contact_name' => 'nom du contact d\'urgence',
            'emergency_contact_phone' => 'téléphone du contact d\'urgence',
            'emergency_contact_relationship' => 'relation avec le contact d\'urgence',
            'insurance_id' => 'assurance',
            'insurance_number' => 'numéro d\'assurance',

            'insurances' => 'assurances',
            'insurances.*.id' => 'assurance',
            'insurances.*.reference' => 'référence de l\'assurance',
            'insurances.*.is_primary' => 'assurance principale',
            'insurances.*.is_active' => 'assurance active',
            'insurances.*.valid_from' => 'valide à partir de',
            'insurances.*.valid_until' => 'valide jusqu\'à',
        ];
    }
}
