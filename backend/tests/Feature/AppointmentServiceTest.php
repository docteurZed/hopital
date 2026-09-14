<?php

use App\Models\AppointmentResource;
use App\Models\Patient;
use App\Models\Unit;
use App\Models\User;
use App\Services\Admin\AppointmentService;
use Illuminate\Validation\ValidationException;

test('appointments prevent professional time conflicts without creating an encounter', function () {
    $patient = Patient::query()->create(['first_name' => 'Aminata', 'last_name' => 'Ba', 'phone' => '0101010101']);
    $professional = User::factory()->create();
    $unit = Unit::query()->create(['name' => 'Cardiologie', 'code' => 'CARD', 'type' => 'clinic', 'is_active' => true]);
    $resource = AppointmentResource::query()->create(['unit_id' => $unit->id, 'name' => 'Salle 1', 'is_active' => true]);
    $service = app(AppointmentService::class);

    $appointment = $service->create(['patient_id' => $patient->id, 'unit_id' => $unit->id, 'professional_id' => $professional->id, 'appointment_resource_id' => $resource->id, 'type' => 'consultation', 'start_at' => '2026-09-10 09:00:00', 'end_at' => '2026-09-10 09:30:00']);

    expect($appointment->encounter_id)->toBeNull();
    expect(fn () => $service->create(['patient_id' => $patient->id, 'unit_id' => $unit->id, 'professional_id' => $professional->id, 'type' => 'consultation', 'start_at' => '2026-09-10 09:15:00', 'end_at' => '2026-09-10 09:45:00']))->toThrow(ValidationException::class);
});
