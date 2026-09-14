<?php

use App\Models\Prestation;
use App\Services\Admin\PrestationService;

test('a care prestation stores optional nursing defaults in its existing catalogue record', function () {
    $prestation = app(PrestationService::class)->create([
        'name' => 'Pansement simple',
        'type' => 'soin',
        'description' => 'Pansement standard',
        'is_active' => false,
        'unit_ids' => [],
        'care_profile' => [
            'category' => 'Pansement',
            'default_duration_days' => 5,
            'default_frequency' => '1 fois par jour',
            'default_schedule_times' => ['08:00'],
            'default_instructions' => 'Surveiller l’état de la plaie.',
        ],
    ]);

    $profile = $prestation->careCatalogProfile()->firstOrFail();
    expect($prestation->module_type->value)->toBe('care');
    expect($profile->category)->toBe('Pansement');
    expect($profile->default_schedule_times)->toBe(['08:00']);
});

test('a non-care prestation does not create a nursing profile', function () {
    $prestation = app(PrestationService::class)->create([
        'name' => 'Consultation générale',
        'type' => 'consultation',
        'is_active' => false,
        'unit_ids' => [],
        'care_profile' => [
            'category' => 'Ne doit pas être retenu',
        ],
    ]);

    expect(Prestation::query()->findOrFail($prestation->id)->careCatalogProfile)->toBeNull();
});
