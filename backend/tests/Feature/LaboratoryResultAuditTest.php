<?php

use App\Models\LaboratoryResult;
use App\Models\LaboratorySpecimen;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Prestation;
use App\Models\PrestationUnit;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visit;
use App\Services\Admin\ClinicalExecutionService;
use Illuminate\Validation\ValidationException;

test('laboratory result saves are auditable and validated results are immutable', function () {
    $user = User::factory()->create();
    $patient = Patient::query()->create(['first_name' => 'Awa', 'last_name' => 'Traore', 'phone' => '0607080910']);
    $visit = Visit::query()->create(['patient_id' => $patient->id, 'status' => 'in_progress', 'created_by' => $user->id, 'arrival_at' => now()]);
    $unit = Unit::query()->create(['name' => 'Laboratoire', 'code' => 'LAB', 'type' => 'medico_technique', 'is_active' => true]);
    $prestation = Prestation::query()->create(['name' => 'Glycémie', 'type' => 'laboratoire', 'module_type' => 'laboratory', 'is_active' => true]);
    $prestationUnit = PrestationUnit::query()->create(['prestation_id' => $prestation->id, 'unit_id' => $unit->id, 'validity' => true]);
    $order = Order::query()->create(['visit_id' => $visit->id, 'unit_id' => $unit->id, 'priority' => 'routine', 'status' => 'requested']);
    $item = OrderItem::query()->create(['order_id' => $order->id, 'prestation_unit_id' => $prestationUnit->id, 'workflow_status' => 'ready']);
    $specimen = LaboratorySpecimen::query()->create([
        'visit_id' => $visit->id,
        'type' => 'Sang',
        'collected_by' => $user->id,
        'status' => 'collected',
    ]);
    $specimen->orderItems()->attach($item->id);

    $service = app(ClinicalExecutionService::class);
    $result = $service->upsertLaboratoryResult($item, [
        'conclusion' => 'Contrôle recommandé',
        'items' => [['analyte_name' => 'Glucose', 'value' => '1.20', 'unit' => 'g/L', 'is_abnormal' => false]],
    ], $user);
    $service->validateLaboratoryResult($item->fresh(), $user);

    expect($result->revisions()->count())->toBe(2);
    expect(LaboratoryResult::query()->findOrFail($result->id)->validated_at)->not->toBeNull();

    expect(fn () => $service->upsertLaboratoryResult($item->fresh(), ['conclusion' => 'Modifié'], $user))
        ->toThrow(ValidationException::class);
});
