<?php

use App\Models\ClinicalFormField;
use App\Models\ClinicalFormSection;
use App\Models\ClinicalFormTemplate;
use App\Models\ClinicalFormValue;
use App\Models\Consultation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Prestation;
use App\Models\PrestationUnit;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visit;
use App\Services\Admin\ClinicalExecutionService;
use App\Services\Admin\ClinicalFormService;

function consultationItemForClinicalFormTest(): array
{
    $user = User::factory()->create();
    $patient = Patient::query()->create([
        'first_name' => 'Jean',
        'last_name' => 'Patient',
        'phone' => '0102030405',
    ]);
    $unit = Unit::query()->create([
        'name' => 'Cardiologie',
        'code' => 'CARD',
        'type' => 'clinic',
        'is_active' => true,
    ]);
    $prestation = Prestation::query()->create([
        'name' => 'Consultation cardiologique',
        'type' => 'consultation',
        'module_type' => 'consultation',
        'is_active' => true,
    ]);
    $prestationUnit = PrestationUnit::query()->create([
        'prestation_id' => $prestation->id,
        'unit_id' => $unit->id,
        'validity' => true,
    ]);
    $visit = Visit::query()->create([
        'patient_id' => $patient->id,
        'status' => 'in_progress',
        'arrival_at' => now(),
        'created_by' => $user->id,
    ]);
    $order = Order::query()->create([
        'visit_id' => $visit->id,
        'unit_id' => $unit->id,
        'priority' => 'routine',
        'status' => 'requested',
    ]);
    $item = OrderItem::query()->create([
        'order_id' => $order->id,
        'prestation_unit_id' => $prestationUnit->id,
        'workflow_status' => 'ready',
    ]);

    return compact('user', 'unit', 'item');
}

test('a consultation keeps its selected template and records clinical value revisions', function () {
    ['user' => $user, 'unit' => $unit, 'item' => $item] = consultationItemForClinicalFormTest();

    $template = ClinicalFormTemplate::query()->create([
        'unit_id' => $unit->id,
        'name' => 'Cardiologie',
        'status' => 'published',
        'created_by' => $user->id,
        'published_at' => now(),
    ]);
    $section = ClinicalFormSection::query()->create([
        'clinical_form_template_id' => $template->id,
        'label' => 'Facteurs de risque',
    ]);
    $weight = ClinicalFormField::query()->create([
        'clinical_form_section_id' => $section->id,
        'field_key' => 'weight',
        'label' => 'Poids',
        'field_type' => 'decimal',
        'unit' => 'kg',
        'is_required' => true,
    ]);
    $risk = ClinicalFormField::query()->create([
        'clinical_form_section_id' => $section->id,
        'field_key' => 'smoking',
        'label' => 'Tabagisme',
        'field_type' => 'single_choice',
        'options' => ['non', 'oui'],
    ]);
    $diagnostic = ClinicalFormField::query()->create([
        'clinical_form_section_id' => $section->id,
        'field_key' => 'diagnostic',
        'label' => 'Diagnostic',
        'field_type' => 'long_text',
        'is_required' => true,
    ]);

    // The clinical routing listener can create an empty consultation before execution starts.
    Consultation::query()->create(['order_item_id' => $item->id]);

    $service = app(ClinicalExecutionService::class);
    $consultation = $service->upsertConsultation($item, [
        'clinical_values' => [
            ['field_id' => $weight->id, 'value' => 71.5],
            ['field_id' => $risk->id, 'value' => 'non'],
            ['field_id' => $diagnostic->id, 'value' => 'Trouble du rythme à investiguer'],
        ],
    ], $user);

    expect($consultation->clinical_form_template_id)->toBe($template->id);
    expect(ClinicalFormValue::query()->where('consultation_id', $consultation->id)->count())->toBe(3);

    $service->upsertConsultation($item->fresh(), [
        'clinical_values' => [
            ['field_id' => $weight->id, 'value' => 72.25],
        ],
    ], $user);

    $value = ClinicalFormValue::query()->where('clinical_form_field_id', $weight->id)->firstOrFail();
    expect($value->value_decimal)->toBe('72.2500');
    expect($value->revisions()->count())->toBe(2);
    expect($consultation->fresh()->clinical_form_template_id)->toBe($template->id);
    expect($consultation->fresh()->chief_complaint)->toBeNull();
    expect($service->completeConsultation($item->fresh(), $user)->order_item_id)->toBe($item->id);
});

test('a template remains unique per unit and can be updated after publication', function () {
    ['user' => $user, 'unit' => $unit] = consultationItemForClinicalFormTest();
    $service = app(ClinicalFormService::class);
    $draft = $service->createTemplate([
        'unit_id' => $unit->id,
        'name' => 'Brouillon',
        'sections' => [[
            'label' => 'Évaluation',
            'fields' => [['field_key' => 'note', 'label' => 'Note', 'field_type' => 'text']],
        ]],
    ], $user);

    $updated = $service->updateTemplate($draft, [
        'unit_id' => $unit->id,
        'name' => 'Brouillon révisé',
        'sections' => [[
            'label' => 'Évaluation révisée',
            'fields' => [['field_key' => 'comment', 'label' => 'Commentaire', 'field_type' => 'long_text']],
        ]],
    ]);

    expect($updated->name)->toBe('Brouillon révisé')
        ->and($updated->sections->first()->fields->first()->field_key)->toBe('comment');

    $service->publishTemplate($updated);
    $publishedUpdate = $service->updateTemplate($updated->fresh(), [
        'unit_id' => $unit->id,
        'name' => 'Template cardiologie actif',
        'sections' => [[
            'label' => 'Évaluation',
            'fields' => [['field_key' => 'note', 'label' => 'Note', 'field_type' => 'text']],
        ]],
    ]);

    expect($publishedUpdate->status)->toBe('published')
        ->and($publishedUpdate->name)->toBe('Template cardiologie actif')
        ->and($publishedUpdate->unit_id)->toBe($unit->id);
});
