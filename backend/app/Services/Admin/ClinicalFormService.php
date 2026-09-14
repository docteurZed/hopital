<?php

namespace App\Services\Admin;

use App\Models\ClinicalFormField;
use App\Models\ClinicalFormTemplate;
use App\Models\ClinicalFormValue;
use App\Models\CareExecution;
use App\Models\CareExecutionFormValue;
use App\Models\Consultation;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalFormService
{
    public function createTemplate(array $data, User $user): ClinicalFormTemplate
    {
        return DB::transaction(function () use ($data, $user) {
            $template = ClinicalFormTemplate::query()->create([
                'unit_id' => $data['unit_id'] ?? null,
                'prestation_unit_id' => $data['prestation_unit_id'] ?? null,
                'module_type' => $data['module_type'] ?? 'consultation',
                'name' => $data['name'],
                'status' => 'draft',
                'description' => $data['description'] ?? null,
                'created_by' => $user->id,
            ]);

            foreach ($data['sections'] as $sectionData) {
                $section = $template->sections()->create([
                    'label' => $sectionData['label'],
                    'description' => $sectionData['description'] ?? null,
                    'sort_order' => $sectionData['sort_order'] ?? 0,
                ]);

                foreach ($sectionData['fields'] as $fieldData) {
                    $section->fields()->create([
                        'field_key' => $fieldData['field_key'],
                        'label' => $fieldData['label'],
                        'field_type' => $fieldData['field_type'],
                        'unit' => $fieldData['unit'] ?? null,
                        'options' => $fieldData['options'] ?? null,
                        'is_required' => $fieldData['is_required'] ?? false,
                        'sort_order' => $fieldData['sort_order'] ?? 0,
                    ]);
                }
            }

            return $template->fresh('sections.fields');
        });
    }

    public function publishTemplate(ClinicalFormTemplate $template): ClinicalFormTemplate
    {
        $template->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return $template->fresh('sections.fields');
    }

    public function updateTemplate(ClinicalFormTemplate $template, array $data): ClinicalFormTemplate
    {
        return DB::transaction(function () use ($template, $data) {
            $status = $template->status;
            $template->update([
                'unit_id' => $data['unit_id'] ?? null,
                'prestation_unit_id' => $data['prestation_unit_id'] ?? $template->prestation_unit_id,
                'module_type' => $data['module_type'] ?? ($template->module_type instanceof \BackedEnum ? $template->module_type->value : $template->module_type),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $status,
            ]);
            $template->sections()->delete();

            foreach ($data['sections'] as $sectionData) {
                $section = $template->sections()->create([
                    'label' => $sectionData['label'],
                    'description' => $sectionData['description'] ?? null,
                    'sort_order' => $sectionData['sort_order'] ?? 0,
                ]);

                foreach ($sectionData['fields'] as $fieldData) {
                    $section->fields()->create([
                        'field_key' => $fieldData['field_key'],
                        'label' => $fieldData['label'],
                        'field_type' => $fieldData['field_type'],
                        'unit' => $fieldData['unit'] ?? null,
                        'options' => $fieldData['options'] ?? null,
                        'is_required' => $fieldData['is_required'] ?? false,
                        'sort_order' => $fieldData['sort_order'] ?? 0,
                    ]);
                }
            }

            return $template->fresh('sections.fields');
        });
    }

    public function assignTemplate(Consultation $consultation, OrderItem $orderItem): ?ClinicalFormTemplate
    {
        if ($consultation->clinical_form_template_id !== null) {
            return $consultation->clinicalFormTemplate;
        }

        $template = $this->resolveTemplate($orderItem, 'consultation');
        if ($template === null) {
            throw ValidationException::withMessages([
                'clinical_form_template' => ['Aucun modèle clinique publié ne correspond à cette unité.'],
            ]);
        }

        $consultation->update(['clinical_form_template_id' => $template->id]);

        return $template;
    }

    public function assignCareTemplate(CareExecution $careExecution, OrderItem $orderItem): ?ClinicalFormTemplate
    {
        if ($careExecution->clinical_form_template_id !== null) {
            return $careExecution->clinicalFormTemplate;
        }

        $template = $this->resolveTemplate($orderItem, 'care');
        if ($template === null) return null;

        $careExecution->update(['clinical_form_template_id' => $template->id]);
        return $template;
    }

    public function storeCareValues(CareExecution $careExecution, array $submittedValues, User $user): void
    {
        if ($submittedValues === []) return;
        $template = $careExecution->clinicalFormTemplate;
        if ($template === null) {
            throw ValidationException::withMessages(['clinical_values' => ['Aucun formulaire de soin publié ne correspond à cette unité.']]);
        }

        $fields = $template->sections()->with('fields')->get()->flatMap(fn ($section) => $section->fields)->keyBy('id');
        $submittedByField = collect($submittedValues)->keyBy('field_id');
        if ($submittedByField->count() !== count($submittedValues)) {
            throw ValidationException::withMessages(['clinical_values' => ['Un champ de soin ne peut être fourni qu’une seule fois.']]);
        }
        foreach ($submittedByField as $fieldId => $submittedValue) {
            $field = $fields->get((int) $fieldId);
            if ($field === null) throw ValidationException::withMessages(['clinical_values' => ['Un champ ne fait pas partie du formulaire de soin.']]);
            $attributes = $this->valueAttributes($field, $submittedValue['value'] ?? null);
            $value = CareExecutionFormValue::query()->firstOrNew([
                'care_execution_id' => $careExecution->id,
                'clinical_form_field_id' => $field->id,
            ]);
            $value->fill($attributes)->save();
        }
    }

    public function assertRequiredCareValues(CareExecution $careExecution): void
    {
        if ($careExecution->clinical_form_template_id === null) return;
        $requiredFields = ClinicalFormField::query()
            ->whereHas('section', fn ($query) => $query->where('clinical_form_template_id', $careExecution->clinical_form_template_id))
            ->where('is_required', true)->get();
        $values = $careExecution->clinicalValues()->get()->keyBy('clinical_form_field_id');
        foreach ($requiredFields as $field) {
            $value = $values->get($field->id);
            if ($value === null || $this->isEmpty(Arr::only($value->getAttributes(), $this->valueColumns()))) {
                throw ValidationException::withMessages(['clinical_values' => ["Le champ {$field->label} est obligatoire."]]);
            }
        }
    }

    public function storeValues(Consultation $consultation, array $submittedValues, User $user): void
    {
        if ($submittedValues === []) {
            return;
        }

        $template = $consultation->clinicalFormTemplate;
        if ($template === null) {
            throw ValidationException::withMessages([
                'clinical_values' => ['Aucun formulaire clinique publié ne correspond à cette consultation.'],
            ]);
        }

        $fields = $template->sections()
            ->with('fields')
            ->get()
            ->flatMap(fn ($section) => $section->fields)
            ->keyBy('id');

        $submittedByField = collect($submittedValues)->keyBy('field_id');
        if ($submittedByField->count() !== count($submittedValues)) {
            throw ValidationException::withMessages([
                'clinical_values' => ['Un champ clinique ne peut être fourni qu’une seule fois.'],
            ]);
        }

        foreach ($submittedByField as $fieldId => $submittedValue) {
            $field = $fields->get((int) $fieldId);
            if ($field === null) {
                throw ValidationException::withMessages([
                    'clinical_values' => ['Un champ ne fait pas partie du formulaire clinique de cette consultation.'],
                ]);
            }

            $attributes = $this->valueAttributes($field, $submittedValue['value'] ?? null);
            $value = ClinicalFormValue::query()->firstOrNew([
                'consultation_id' => $consultation->id,
                'clinical_form_field_id' => $field->id,
            ]);
            $action = $value->exists ? ($this->isEmpty($attributes) ? 'cleared' : 'updated') : 'created';

            $value->fill($attributes);
            if ($value->isDirty() || !$value->exists) {
                $value->save();
                $value->revisions()->create([
                    'action' => $action,
                    ...$attributes,
                    'changed_by' => $user->id,
                    'changed_at' => now(),
                ]);
            }
        }

    }

    public function assertRequiredValues(Consultation $consultation): void
    {
        if ($consultation->clinical_form_template_id === null) {
            return;
        }

        $requiredFields = ClinicalFormField::query()
            ->whereHas('section', fn ($query) => $query->where('clinical_form_template_id', $consultation->clinical_form_template_id))
            ->where('is_required', true)
            ->get();
        $values = ClinicalFormValue::query()
            ->where('consultation_id', $consultation->id)
            ->get()
            ->keyBy('clinical_form_field_id');

        foreach ($requiredFields as $field) {
            $value = $values->get($field->id);
            if ($value === null || $this->isEmpty(Arr::only($value->getAttributes(), $this->valueColumns()))) {
                throw ValidationException::withMessages([
                    'clinical_values' => ["Le champ {$field->label} est obligatoire."],
                ]);
            }
        }
    }

    public function valueForKeys(Consultation $consultation, array $fieldKeys): ?string
    {
        $value = ClinicalFormValue::query()
            ->where('consultation_id', $consultation->id)
            ->whereHas('field', fn ($query) => $query->whereIn('field_key', $fieldKeys))
            ->orderByDesc('id')
            ->first();

        return $value?->value_text ?? $value?->value_decimal;
    }

    public function resolveTemplate(OrderItem $orderItem, string $moduleType = 'consultation'): ?ClinicalFormTemplate
    {
        $orderItem->loadMissing('order');
        $unitId = $orderItem->order?->unit_id;

        return ClinicalFormTemplate::query()
            ->published()
            ->where('module_type', $moduleType)
            ->where(function ($query) use ($orderItem) {
                $query->where('prestation_unit_id', $orderItem->prestation_unit_id)
                    ->orWhereNull('prestation_unit_id');
            })
            ->where(function ($query) use ($unitId) {
                $query->whereNull('unit_id');
                if ($unitId !== null) {
                    $query->orWhere('unit_id', $unitId);
                }
            })
            ->orderByRaw('CASE WHEN prestation_unit_id = ? THEN 0 WHEN unit_id = ? THEN 1 ELSE 2 END', [$orderItem->prestation_unit_id, $unitId])
            ->first();
    }

    private function valueAttributes(ClinicalFormField $field, mixed $value): array
    {
        $attributes = array_fill_keys($this->valueColumns(), null);

        if ($value === null || $value === '') {
            return $attributes;
        }

        switch ($field->field_type) {
            case 'text':
            case 'long_text':
                $attributes['value_text'] = $this->stringValue($field, $value);
                break;
            case 'integer':
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->invalidValue($field);
                }
                $attributes['value_decimal'] = (int) $value;
                break;
            case 'decimal':
                if (!is_numeric($value)) {
                    $this->invalidValue($field);
                }
                $attributes['value_decimal'] = $value;
                break;
            case 'date':
                $attributes['value_date'] = $this->dateValue($field, $value, 'Y-m-d');
                break;
            case 'time':
                $attributes['value_time'] = $this->dateValue($field, $value, 'H:i');
                break;
            case 'boolean':
                if (!is_bool($value)) {
                    $this->invalidValue($field);
                }
                $attributes['value_boolean'] = $value;
                break;
            case 'single_choice':
                $attributes['value_text'] = $this->choiceValue($field, $value);
                break;
            case 'multiple_choice':
                if (!is_array($value) || array_diff($value, $field->options ?? []) !== []) {
                    $this->invalidValue($field);
                }
                $attributes['value_json'] = array_values($value);
                break;
            default:
                $this->invalidValue($field);
        }

        return $attributes;
    }

    private function stringValue(ClinicalFormField $field, mixed $value): string
    {
        if (!is_string($value)) {
            $this->invalidValue($field);
        }

        return $value;
    }

    private function choiceValue(ClinicalFormField $field, mixed $value): string
    {
        if (!is_string($value) || !in_array($value, $field->options ?? [], true)) {
            $this->invalidValue($field);
        }

        return $value;
    }

    private function dateValue(ClinicalFormField $field, mixed $value, string $format): string
    {
        if (!is_string($value) || !Carbon::hasFormat($value, $format)) {
            $this->invalidValue($field);
        }

        return $format === 'H:i' ? Carbon::createFromFormat($format, $value)->format('H:i:s') : $value;
    }

    private function invalidValue(ClinicalFormField $field): never
    {
        throw ValidationException::withMessages([
            'clinical_values' => ["La valeur du champ {$field->label} est invalide."],
        ]);
    }

    private function valueColumns(): array
    {
        return ['value_text', 'value_decimal', 'value_boolean', 'value_date', 'value_time', 'value_json'];
    }

    private function isEmpty(array $attributes): bool
    {
        foreach ($attributes as $value) {
            if ($value !== null && $value !== []) {
                return false;
            }
        }

        return true;
    }
}
