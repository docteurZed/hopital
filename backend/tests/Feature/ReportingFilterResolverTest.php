<?php

use App\Services\Reporting\ReportingFilterResolver;
use Illuminate\Validation\ValidationException;

test('normalizes a reporting period and transversal filters', function () {
    $filters = app(ReportingFilterResolver::class)->resolve([
        'period' => 'custom',
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-30',
        'unit_id' => '4',
        'professional_id' => '8',
        'prestation_type' => 'consultation',
        'status' => 'completed',
    ]);

    expect($filters['from']->format('Y-m-d H:i:s'))->toBe('2026-09-01 00:00:00');
    expect($filters['to']->format('Y-m-d H:i:s'))->toBe('2026-09-30 23:59:59');
    expect($filters['unit_id'])->toBe(4);
    expect($filters['professional_id'])->toBe(8);
    expect($filters['prestation_type'])->toBe('consultation');
});

test('rejects an inverted custom reporting period', function () {
    expect(fn () => app(ReportingFilterResolver::class)->resolve([
        'period' => 'custom',
        'date_from' => '2026-09-30',
        'date_to' => '2026-09-01',
    ]))->toThrow(ValidationException::class);
});
