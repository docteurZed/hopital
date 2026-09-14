<?php

use App\Models\Billing;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Services\Admin\VisitService;
use Illuminate\Validation\ValidationException;

test('administrative closure does not require financial settlement', function () {
    $user = User::factory()->create();
    $patient = Patient::query()->create(['first_name' => 'Closure', 'last_name' => 'Patient', 'phone' => '0102030405']);
    $visit = Visit::query()->create(['patient_id' => $patient->id, 'status' => 'in_progress', 'created_by' => $user->id, 'arrival_at' => now()]);
    Billing::query()->create(['visit_id' => $visit->id, 'status' => 'issued', 'total_amount' => 100, 'patient_amount' => 100, 'balance_due' => 100, 'created_by' => $user->id]);

    $service = app(VisitService::class);
    $closed = $service->close($visit);

    expect($closed->clinical_closed_at)->not->toBeNull()
        ->and($closed->administrative_closed_at)->not->toBeNull()
        ->and($closed->financial_closed_at)->toBeNull();

    expect(fn () => $service->closeFinancial($closed))->toThrow(ValidationException::class);
});