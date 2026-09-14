<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use App\Models\PrestationUnitPrice;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrestationUnitPriceRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::MANAGE_PRESTATION_PRICES->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::MANAGE_PRESTATION_PRICES->value),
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
            'insurance_id' => [
                'nullable',
                'exists:insurances,id'
            ],
            'context' => [
                'required_without:insurance_id',
                'nullable',
                Rule::in(['unique', 'day', 'night', 'weekend', 'holiday'])
            ],
            'price' => [
                'required',
                'nullable',
                'numeric',
                'min:0'
            ],
            'pbr' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'coverage_type' => [
                'required_with:insurance_id',
                'nullable',
                Rule::in(['percentage', 'fixed_amount'])
            ],
            'coverage_value' => [
                'required_with:insurance_id',
                'nullable',
                'numeric',
                'min:0'
            ],
            'requires_prior_authorization' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->coverage_type === 'percentage' && $this->coverage_value > 100) {
                $validator->errors()->add('coverage_value', 'Le pourcentage ne doit pas dépasser 100.');
            }

            if ($this->coverage_value && !$this->coverage_type) {
                $validator->errors()->add('coverage_type', 'Précisez le type de couverture.');
            }

            $prestationUnit = $this->route('prestationUnit');
            $currentPrice = $this->route('price');

            $exists = PrestationUnitPrice::query()
                ->where('prestation_unit_id', $prestationUnit->id)
                ->where('context', $this->context)
                ->when(
                    $this->insurance_id,
                    fn($q) => $q->where('insurance_id', $this->insurance_id),
                    fn($q) => $q->whereNull('insurance_id')
                )
                ->when($currentPrice, fn($q) => $q->where('id', '!=', $currentPrice->id))
                ->exists();

            if ($exists) {
                $validator->errors()->add('context', 'Un tarif existe déjà pour cette assurance et ce contexte.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'insurance_id' => 'assurance',
            'context' => 'contexte',
            'price' => 'prix',
            'pbr' => 'prix de base de remboursement',
            'coverage_type' => 'type de couverture',
            'coverage_value' => 'valeur de couverture',
        ];
    }
}
