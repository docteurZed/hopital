<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExamParameterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::UPDATE_PRESTATIONS->value);
    }

    public function rules(): array
    {
        return [
            'prestation_id' => ['required', 'integer', 'exists:prestations,id'],
            'field_key' => ['required', 'string', 'max:100', Rule::unique('exam_parameters', 'field_key')->where('prestation_id', $this->input('prestation_id'))->ignore($this->route('exam_parameter'))],
            'label' => ['required', 'string', 'max:255'],
            'field_type' => ['required', Rule::in(['text', 'number', 'boolean', 'select'])],
            'options' => ['nullable', 'array'],
            'options.*' => ['string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:50'],
            'reference_min' => ['nullable', 'numeric'],
            'reference_max' => ['nullable', 'numeric', 'gte:reference_min'],
            'is_required' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'ranges' => ['nullable', 'array'],
            'ranges.*.gender' => ['required', Rule::in(['male', 'female', 'both'])],
            'ranges.*.min_age_days' => ['nullable', 'integer', 'min:0'],
            'ranges.*.max_age_days' => ['nullable', 'integer', 'min:0', 'gte:ranges.*.min_age_days'],
            'ranges.*.reference_min' => ['nullable', 'numeric'],
            'ranges.*.reference_max' => ['nullable', 'numeric', 'gte:ranges.*.reference_min'],
            'ranges.*.reference_text' => ['nullable', 'string', 'max:255'],
        ];
    }
}