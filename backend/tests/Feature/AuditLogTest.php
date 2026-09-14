<?php

use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use App\Services\Admin\AuditLogService;

test('an audit log records its context and cannot be changed or deleted', function () {
    $actor = User::factory()->create();
    $patient = Patient::query()->create(['first_name' => 'Audit', 'last_name' => 'Patient', 'phone' => '0102030405']);
    $log = app(AuditLogService::class)->record($actor, 'patient.updated', $patient, ['patient_id' => $patient->id], ['phone' => null], ['phone' => '0102030405']);

    expect($log)->toBeInstanceOf(AuditLog::class)
        ->and($log->patient_id)->toBe($patient->id)
        ->and($log->old_values)->toBe(['phone' => null]);

    expect(fn () => $log->update(['event' => 'patient.deleted']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});