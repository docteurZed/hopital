<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class ConsultationDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::UPDATE_VISITS->value);
    }

    public function rules(): array
    {
        return [
            'doctor_id' => ['nullable', 'integer', 'exists:users,id'],
            'chief_complaint' => ['nullable', 'string'],
            'history' => ['nullable', 'string'],
            'physical_exam' => ['nullable', 'string'],
            'diagnostic' => ['nullable', 'string'],
            'treatment_plan' => ['nullable', 'string'],
            'constantes' => ['nullable', 'array'],
            'constantes.*.constante_id' => ['required', 'integer', 'exists:constantes,id'],
            'constantes.*.value' => ['nullable', 'string', 'max:255'],
            'constantes.*.unit' => ['nullable', 'string', 'max:50'],
            'constantes.*.normality_status' => ['nullable', 'string', 'max:100'],
            'constantes.*.comment' => ['nullable', 'string'],
            'medical_infos' => ['nullable', 'array'],
            'medical_infos.*.medical_info_id' => ['required', 'integer', 'exists:medical_infos,id'],
            'medical_infos.*.value' => ['nullable'],
        ];
    }
}
