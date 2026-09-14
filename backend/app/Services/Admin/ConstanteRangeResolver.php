<?php

namespace App\Services\Admin;

use App\Models\Constante;
use App\Models\ConstanteRange;
use App\Models\Patient;
use Carbon\Carbon;

class ConstanteRangeResolver
{
    /**
     * Resout la plage de reference applicable a un patient pour une constante donnee.
     * Le suivi prenatal n'existe pas encore au dossier patient : on resout toujours en 'postnatal'.
     */
    public function resolve(Constante $constante, Patient $patient, ?Carbon $at = null): ?ConstanteRange
    {
        $at ??= now();

        if ($patient->birth_date) {
            $ageDays = $patient->birth_date->diffInDays($at);
        } elseif ($patient->estimated_age !== null) {
            $ageDays = (int) round((float) $patient->estimated_age * 365.25);
        } else {
            return null;
        }

        $gender = $patient->gender?->value ?? $patient->gender;

        return $constante->ranges()
            ->where('period', 'postnatal')
            ->whereIn('gender', array_filter([$gender, 'both']))
            ->where(function ($query) use ($ageDays) {
                $query->whereNull('min_age_days')->orWhere('min_age_days', '<=', $ageDays);
            })
            ->where(function ($query) use ($ageDays) {
                $query->whereNull('max_age_days')->orWhere('max_age_days', '>=', $ageDays);
            })
            ->orderByRaw("CASE WHEN gender = ? THEN 0 ELSE 1 END", [$gender])
            ->first();
    }

    /**
     * Determine si une valeur saisie est hors des bornes de la plage resolue.
     */
    public function isAbnormal(ConstanteRange $range, string $value): ?bool
    {
        if (!is_numeric($value)) {
            return null;
        }

        $numericValue = (float) $value;

        if (($range->reference_type?->value ?? $range->reference_type) === 'range') {
            if ($range->reference_min !== null && $numericValue < (float) $range->reference_min) {
                return true;
            }
            if ($range->reference_max !== null && $numericValue > (float) $range->reference_max) {
                return true;
            }
            return false;
        }

        if ($range->reference_value !== null) {
            return abs($numericValue - (float) $range->reference_value) > 0.0001;
        }

        return null;
    }
}
