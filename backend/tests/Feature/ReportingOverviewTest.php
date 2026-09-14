<?php

use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Services\Reporting\ReportingOverviewService;

test('reporting overview distinguishes newly created patients from opened visits', function () {
    $user = User::factory()->create();
    $patient = Patient::query()->create(['first_name' => 'Mariam', 'last_name' => 'Sow', 'phone' => '0202020202']);
    Visit::query()->create(['patient_id' => $patient->id, 'status' => 'waiting', 'arrival_at' => now(), 'created_by' => $user->id]);

    $overview = app(ReportingOverviewService::class)->overview(['period' => 'today']);

    expect($overview['patients_created'])->toBe(1);
    expect($overview['visits_opened'])->toBe(1);
    expect($overview['beds']['total'])->toBe(0);
});
