<?php

use App\Models\Unit;
use App\Models\User;
use App\Services\Admin\UnitAccessService;

test('a user can only access an assigned unit', function () {
    $user = User::factory()->create();
    $assignedUnit = Unit::query()->create([
        'name' => 'Unité assignée',
        'code' => 'UNIT-ASSIGNED',
        'type' => 'clinic',
        'is_active' => true,
    ]);
    $otherUnit = Unit::query()->create([
        'name' => 'Autre unité',
        'code' => 'UNIT-OTHER',
        'type' => 'clinic',
        'is_active' => true,
    ]);
    $user->units()->attach($assignedUnit);

    $service = app(UnitAccessService::class);

    expect($service->canAccessUnit($user, $assignedUnit->id))->toBeTrue()
        ->and($service->canAccessUnit($user, $otherUnit->id))->toBeFalse()
        ->and($service->canAccessAnyUnit($user, [$otherUnit->id, $assignedUnit->id]))->toBeTrue()
        ->and($service->canAccessAnyUnit($user, [$otherUnit->id]))->toBeFalse();
});