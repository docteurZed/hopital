<?php

use App\Models\Appointment;
use App\Models\AppointmentResource;
use App\Models\Patient;
use App\Models\Unit;
use App\Models\User;

test('an appointment plans a future patient interaction without creating an encounter', function () {
    $patient = Patient::query()->create([
        'first_name' => 'Fatou',
        'last_name' => 'Kone',
        'phone' => '0708091011',
    ]);
    $professional = User::factory()->create();
    $unit = Unit::query()->create([
        'name' => 'Cardiologie',
        'code' => 'CARD',
        'type' => 'clinic',
        'is_active' => true,
    ]);
    $resource = AppointmentResource::query()->create([
        'unit_id' => $unit->id,
        'name' => 'Salle consultation 1',
        'resource_type' => 'room',
    ]);

    $appointment = Appointment::query()->create([
        'patient_id' => $patient->id,
        'unit_id' => $unit->id,
        'professional_id' => $professional->id,
        'appointment_resource_id' => $resource->id,
        'type' => 'consultation',
        'status' => 'scheduled',
        'start_at' => now()->addDay()->setTime(9, 0),
        'end_at' => now()->addDay()->setTime(9, 30),
        'source' => 'manual',
    ]);

    expect($appointment->encounter_id)->toBeNull();
    expect($appointment->patient->is($patient))->toBeTrue();
    expect($appointment->professional->is($professional))->toBeTrue();
    expect($appointment->resource->is($resource))->toBeTrue();
    expect($patient->appointments()->count())->toBe(1);
});
