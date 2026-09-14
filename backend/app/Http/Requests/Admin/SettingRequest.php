<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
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
            'PUT', 'PATCH' => $user->can(PermissionEnum::UPDATE_SETTINGS->value),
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
        $setting = $this->route('setting');
        $rules = match ($setting?->type) {
            'boolean' => ['required', 'boolean'],
            'integer' => ['required', 'integer', 'min:0'],
            'json' => ['required', 'json'],
            default => ['nullable', 'string', 'max:5000'],
        };

        return [
            'value' => $rules,
        ];
    }

    public function attributes(): array
    {
        return [
            'value' => 'valeur',
        ];
    }
}
