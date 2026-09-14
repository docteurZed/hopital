<?php

use App\Models\Setting;
use Database\Seeders\SettingSeeder;

test('the settings seeder provisions advanced domain settings without duplicates', function () {
    app(SettingSeeder::class)->run();
    app(SettingSeeder::class)->run();

    expect(Setting::query()->where('group', 'clinique')->where('key', 'require_consultation_diagnosis')->count())->toBe(1);
    expect(Setting::query()->where('group', 'stock')->where('key', 'low_stock_threshold')->value('type'))->toBe('integer');
    expect(Setting::query()->where('group', 'agenda')->where('key', 'default_appointment_duration_minutes')->value('value'))->toBe('30');
    expect(Setting::query()->where('group', 'finance')->where('key', 'require_cash_session_for_cash_payment')->value('type'))->toBe('boolean');
});
