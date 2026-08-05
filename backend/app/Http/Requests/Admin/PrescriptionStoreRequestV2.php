<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class PrescriptionStoreRequestV2 extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::UPDATE_VISITS->value);
    }

    public function rules(): array
    {
        return [
            'visit_id' => ['required', 'integer', 'exists:visits,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'prescribed_by' => ['nullable', 'integer', 'exists:users,id'],
            'prescribed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medication_id' => ['nullable', 'integer', 'exists:medications,id'],
            'items.*.medication_strength_id' => ['nullable', 'integer', 'exists:medication_strengths,id'],
            'items.*.medication_route_id' => ['nullable', 'integer', 'exists:medication_routes,id'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'items.*.dosage' => ['nullable', 'string', 'max:100'],
            'items.*.frequency' => ['nullable', 'string', 'max:100'],
            'items.*.duration' => ['nullable', 'string', 'max:100'],
            'items.*.instructions' => ['nullable', 'string'],
        ];
    }
}
