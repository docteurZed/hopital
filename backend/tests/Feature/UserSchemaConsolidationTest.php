<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class, RefreshDatabase::class);

it('stores insurance and holiday data directly on users', function () {
    $columns = [
        'insurance_code',
        'insurance_name',
        'insurance_phone',
        'insurance_email',
        'insurance_address',
        'insurance_is_active',
        'holiday_name',
        'holiday_date',
    ];

    expect(Schema::hasColumns('users', $columns))->toBeTrue();
});
