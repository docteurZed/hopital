<?php

use App\Models\Holiday;
use App\Services\Admin\PricingService;
use Carbon\Carbon;

test('resolve context prioritizes holiday over weekend and night', function () {
    Holiday::query()->create([
        'name' => 'Jour férié test',
        'date' => Carbon::parse('2026-08-15'),
    ]);

    $pricing = new PricingService();

    expect($pricing->resolveContext(Carbon::parse('2026-08-15 22:30')))->toBe('holiday');
    expect(Holiday::isHoliday(Carbon::parse('2026-08-15')))->toBeTrue();
});

test('resolve context prioritizes weekend over night and keeps weekend during the day', function () {
    $pricing = new PricingService();

    expect($pricing->resolveContext(Carbon::parse('2026-08-16 22:30')))->toBe('weekend');
    expect($pricing->resolveContext(Carbon::parse('2026-08-16 10:30')))->toBe('weekend');
});
