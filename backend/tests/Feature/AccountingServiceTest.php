<?php

use App\Models\AccountingAccount;
use App\Models\Billing;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Services\Admin\AccountingService;

test('posting a billing creates one balanced and idempotent accounting entry', function () {
    foreach ([['411', 'Créances', 'asset'], ['706', 'Produits', 'revenue']] as [$code, $name, $type]) {
        AccountingAccount::query()->create(['code' => $code, 'name' => $name, 'type' => $type, 'is_active' => true]);
    }
    $user = User::factory()->create();
    $patient = Patient::query()->create(['first_name' => 'Compta', 'last_name' => 'Test', 'phone' => '0102030405']);
    $visit = Visit::query()->create(['patient_id' => $patient->id, 'status' => 'in_progress', 'arrival_at' => now(), 'created_by' => $user->id]);
    $billing = Billing::query()->create(['visit_id' => $visit->id, 'status' => 'issued', 'total_amount' => 15000, 'patient_amount' => 15000, 'balance_due' => 15000, 'created_by' => $user->id]);

    $service = app(AccountingService::class);
    $entry = $service->postBilling($billing, $user);
    $duplicate = $service->postBilling($billing, $user);

    expect($entry->id)->toBe($duplicate->id)
        ->and((float) $entry->lines->sum('debit'))->toBe(15000.0)
        ->and((float) $entry->lines->sum('credit'))->toBe(15000.0);
});