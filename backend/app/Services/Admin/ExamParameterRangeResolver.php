<?php

namespace App\Services\Admin;

use App\Models\ExamParameter;
use App\Models\ExamParameterRange;
use App\Models\Patient;

class ExamParameterRangeResolver
{
    public function resolve(ExamParameter $parameter, Patient $patient): ?ExamParameterRange
    {
        $gender = $patient->gender?->value ?? $patient->gender;

        if (!$patient->birth_date) {
            return $parameter->ranges()
                ->whereIn('gender', array_filter([$gender, 'both']))
                ->orderByRaw('CASE WHEN gender = ? THEN 0 ELSE 1 END', [$gender])
                ->orderBy('min_age_days')
                ->first();
        }

        $ageDays = $patient->birth_date->diffInDays(now());

        return $parameter->ranges()
            ->whereIn('gender', array_filter([$gender, 'both']))
            ->where(fn ($query) => $query->whereNull('min_age_days')->orWhere('min_age_days', '<=', $ageDays))
            ->where(fn ($query) => $query->whereNull('max_age_days')->orWhere('max_age_days', '>=', $ageDays))
            ->orderByRaw('CASE WHEN gender = ? THEN 0 ELSE 1 END', [$gender])
            ->orderByDesc('min_age_days')
            ->first();
    }

    public function isAbnormal(ExamParameterRange $range, string $value): ?bool
    {
        if (!is_numeric($value)) return null;
        $numericValue = (float) $value;
        return ($range->reference_min !== null && $numericValue < (float) $range->reference_min)
            || ($range->reference_max !== null && $numericValue > (float) $range->reference_max);
    }
}