<?php

use Illuminate\Support\Facades\Schema;

it('keeps insurance and holiday data in dedicated normalized tables', function () {
    expect(Schema::hasTable('insurances'))->toBeTrue()
        ->and(Schema::hasTable('holidays'))->toBeTrue();
});
