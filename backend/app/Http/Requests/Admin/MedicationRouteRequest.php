<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicationRouteRequest extends FormRequest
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
            'POST' => $user->can(PermissionEnum::CREATE_MEDICATION_ROUTES->value),
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_MEDICATION_ROUTES->value),
        };
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $routeId = $this->route('medication_route');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('medication_routes', 'name')->ignore($routeId),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
        ];
    }
}
