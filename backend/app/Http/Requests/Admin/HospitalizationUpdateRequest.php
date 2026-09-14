<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class HospitalizationUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::MANAGE_HOSPITALIZATIONS->value);
    }

    public function rules(): array
    {
        return [
            'hospital_bed_id' => ['nullable', 'integer', 'exists:hospital_beds,id'],
            'room' => ['nullable', 'string', 'max:100'],
            'bed' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ];
    }
}