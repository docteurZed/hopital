<?php

namespace App\Services\Reporting;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class ReportingFilterResolver
{
    /**
     * Normalizes shared reporting filters before they are applied to aggregate queries.
     * All reporting domains use the application's configured timezone and inclusive dates.
     *
     * @return array{from: CarbonImmutable, to: CarbonImmutable, unit_id: int|null, professional_id: int|null, prestation_type: string|null, status: string|null}
     */
    public function resolve(array $filters = []): array
    {
        $timezone = config('app.timezone');
        $now = CarbonImmutable::now($timezone);
        $period = $filters['period'] ?? 'today';

        [$from, $to] = match ($period) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            'yesterday' => [$now->subDay()->startOfDay(), $now->subDay()->endOfDay()],
            'this_week' => [$now->startOfWeek(), $now->endOfWeek()],
            'this_month' => [$now->startOfMonth(), $now->endOfMonth()],
            'previous_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [$now->startOfYear(), $now->endOfYear()],
            'custom' => $this->customPeriod($filters, $timezone),
            default => throw ValidationException::withMessages([
                'period' => ['La période de reporting est invalide.'],
            ]),
        };

        return [
            'from' => $from,
            'to' => $to,
            'unit_id' => isset($filters['unit_id']) ? (int) $filters['unit_id'] : null,
            'professional_id' => isset($filters['professional_id']) ? (int) $filters['professional_id'] : null,
            'prestation_type' => $filters['prestation_type'] ?? null,
            'status' => $filters['status'] ?? null,
        ];
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function customPeriod(array $filters, string $timezone): array
    {
        if (empty($filters['date_from']) || empty($filters['date_to'])) {
            throw ValidationException::withMessages([
                'period' => ['Une période personnalisée exige une date de début et une date de fin.'],
            ]);
        }

        try {
            $from = CarbonImmutable::parse($filters['date_from'], $timezone)->startOfDay();
            $to = CarbonImmutable::parse($filters['date_to'], $timezone)->endOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'period' => ['Les dates de reporting sont invalides.'],
            ]);
        }

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages([
                'date_to' => ['La date de fin doit être postérieure ou égale à la date de début.'],
            ]);
        }

        return [$from, $to];
    }
}
