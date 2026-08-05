<?php

namespace App\Http\Requests\Admin;

use App\Enums\CareExecutionStatusEnum;
use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CareExecutionPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::UPDATE_VISITS->value);
    }

    public function rules(): array
    {
        return [
            'provider_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', Rule::in(CareExecutionStatusEnum::values())],
            'planned_at' => ['nullable', 'date'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
            'details' => ['nullable', 'string'],
        ];
    }
}
