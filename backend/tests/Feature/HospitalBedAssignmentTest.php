<?php

use App\Models\HospitalBed;
use App\Models\HospitalBedAssignment;
use App\Models\Hospitalization;
use App\Models\HospitalRoom;
use App\Models\Patient;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visit;
use App\Services\Admin\HospitalBedAssignmentService;

test('transferring a hospitalization releases the previous bed and records both assignments', function () {
    $user = User::factory()->create();
    $patient = Patient::query()->create([
        'first_name' => 'Marie',
        'last_name' => 'Diallo',
        'phone' => '0102030405',
    ]);
    $visit = Visit::query()->create([
        'patient_id' => $patient->id,
        'status' => 'in_progress',
        'created_by' => $user->id,
        'arrival_at' => now(),
    ]);
    $unit = Unit::query()->create([
        'name' => 'Médecine',
        'code' => 'MED',
        'type' => 'clinic',
        'is_active' => true,
    ]);
    $room = HospitalRoom::query()->create(['unit_id' => $unit->id, 'code' => 'A101']);
    $firstBed = HospitalBed::query()->create(['hospital_room_id' => $room->id, 'code' => 'A']);
    $secondBed = HospitalBed::query()->create(['hospital_room_id' => $room->id, 'code' => 'B']);
    $hospitalization = Hospitalization::query()->create([
        'visit_id' => $visit->id,
        'status' => 'admitted',
        'admitted_at' => now(),
    ]);

    $service = app(HospitalBedAssignmentService::class);
    $service->assign($hospitalization, $firstBed, $user);
    $service->assign($hospitalization->fresh(), $secondBed, $user, 'Transfert clinique');

    expect($hospitalization->fresh()->hospital_bed_id)->toBe($secondBed->id);
    expect($firstBed->fresh()->status)->toBe('available');
    expect($secondBed->fresh()->status)->toBe('occupied');
    expect(HospitalBedAssignment::query()->where('hospitalization_id', $hospitalization->id)->count())->toBe(2);
    expect(HospitalBedAssignment::query()->where('hospital_bed_id', $firstBed->id)->value('released_at'))->not->toBeNull();
});
