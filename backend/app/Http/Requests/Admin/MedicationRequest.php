<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class MedicationRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::CREATE_MEDICATIONS->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_MEDICATIONS->value),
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
        $medicationId = $this->route('medication');

        return [
            'medication_dci_id' => [
                'required',
                Rule::exists('medication_dcis', 'id'),
            ],
            'medication_form_id' => [
                'required', 
                Rule::exists('medication_forms', 'id'),
            ],
            'medication_route_id' => [
                'required',
                Rule::exists('medication_routes', 'id'),
            ],
            'brand' => [
                $this->isMethod('post') ? 'required' : 'sometimes',
                'string',
                'max:255',
            ],
            'code' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('medications', 'code')->ignore($medicationId),
            ],
            'dose' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean', 'sometimes'],

            'packagings' => ['array', 'sometimes'],
            'packagings.*.name' => ['required', 'string', 'max:255'],
            'packagings.*.type' => [
                'required',
                Rule::in(['boite', 'flacon', 'plaquette', 'ampoule', 'sachet', 'autre']),
            ],
            'packagings.*.quantity' => ['required', 'numeric', 'min:1'],
            'packagings.*.unit' => [
                'sometimes',
                Rule::in([
                    'comprime',
                    'gellule',
                    'ampoule',
                    'flacon',
                    'sachet',
                    'suppositoire',
                    'unite',
                    'ml',
                    'g',
                    'mg',
                    'autre',
                ]),
            ],

            'packagings.*.prices' => ['required', 'array', 'min:1'],
            'packagings.*.prices.*.insurance_id' => [
                'nullable',
                Rule::exists('insurances', 'id'),
            ],
            'packagings.*.prices.*.price' => ['required', 'numeric', 'min:0'],
            'packagings.*.prices.*.pbr' => ['nullable', 'numeric', 'min:0'],
            'packagings.*.prices.*.coverage_type' => [
                'nullable',
                Rule::in(['percentage', 'fixed_amount']),
            ],
            'packagings.*.prices.*.coverage_value' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'medication_dci_id' => 'DCI',
            'medication_form_id' => 'forme',
            'medication_route_id' => 'voie',
            'brand' => 'marque',
            'code' => 'code',
            'dose' => 'dose',
            'is_active' => 'actif',
            'packagings.*.name' => 'nom de conditionnement',
            'packagings.*.type' => 'type de conditionnement',
            'packagings.*.quantity' => 'quantité de conditionnement',
            'packagings.*.prices.*.price' => 'prix',
            'packagings.*.prices.*.pbr' => 'PBR',
            'packagings.*.prices.*.coverage_type' => 'type de couverture',
            'packagings.*.prices.*.coverage_value' => 'valeur de couverture',
        ];
    }
}
