<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use App\Enums\ModuleTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClinicalFormTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::UPDATE_CONSULTATIONS->value)
            || (bool) $this->user()?->can(PermissionEnum::UPDATE_SETTINGS->value);
    }

    public function rules(): array
    {
        return [
            'unit_id' => [
                'required',
                'integer',
                'exists:units,id',
                Rule::unique('clinical_form_templates', 'unit_id')
                    ->where(fn ($query) => $query->where('module_type', $this->input('module_type', 'consultation')))
                    ->ignore($this->route('clinicalFormTemplate')),
            ],
            'module_type' => ['required', Rule::in([ModuleTypeEnum::CONSULTATION->value, ModuleTypeEnum::CARE->value])],
            'prestation_unit_id' => [
                Rule::requiredIf(fn () => $this->input('module_type') === ModuleTypeEnum::CARE->value),
                'nullable',
                'integer',
                'exists:prestation_units,id',
                Rule::unique('clinical_form_templates', 'prestation_unit_id')
                    ->where(fn ($query) => $query->where('module_type', $this->input('module_type', 'consultation')))
                    ->ignore($this->route('clinicalFormTemplate')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.label' => ['required', 'string', 'max:255'],
            'sections.*.description' => ['nullable', 'string'],
            'sections.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'sections.*.fields' => ['required', 'array', 'min:1'],
            'sections.*.fields.*.field_key' => ['required', 'string', 'max:100'],
            'sections.*.fields.*.label' => ['required', 'string', 'max:255'],
            'sections.*.fields.*.field_type' => ['required', Rule::in(['text', 'long_text', 'integer', 'decimal', 'date', 'time', 'boolean', 'single_choice', 'multiple_choice'])],
            'sections.*.fields.*.unit' => ['nullable', 'string', 'max:50'],
            'sections.*.fields.*.options' => ['nullable', 'array'],
            'sections.*.fields.*.options.*' => ['string', 'max:255'],
            'sections.*.fields.*.is_required' => ['nullable', 'boolean'],
            'sections.*.fields.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
