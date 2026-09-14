<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Models\Patient;
use App\Models\Visit;

class UnitAccessService
{
    public function canAccessUnit(User $user, ?int $unitId): bool
    {
        if ($this->isGlobalAdministrator($user)) {
            return true;
        }

        return $unitId !== null && $user->units()->whereKey($unitId)->exists();
    }

    public function canAccessAnyUnit(User $user, iterable $unitIds): bool
    {
        if ($this->isGlobalAdministrator($user)) {
            return true;
        }

        $unitIds = collect($unitIds)->filter()->map(fn ($unitId) => (int) $unitId)->unique();

        return $unitIds->isNotEmpty()
            && $user->units()->whereIn('units.id', $unitIds)->exists();
    }

    public function canAccessVisit(User $user, Visit $visit): bool
    {
        if ($this->isGlobalAdministrator($user)) {
            return true;
        }

        return $this->canAccessAnyUnit($user, $visit->orders()->pluck('unit_id'));
    }

    public function canAccessPatientCare(User $user, Patient $patient): bool
    {
        if ($this->isGlobalAdministrator($user)) {
            return true;
        }

        return $this->canAccessAnyUnit(
            $user,
            $patient->visits()->with('orders:id,visit_id,unit_id')->get()->flatMap(fn (Visit $visit) => $visit->orders->pluck('unit_id')),
        );
    }

    public function isGlobalAdministrator(User $user): bool
    {
        return $user->hasAnyRole(['super_administrateur', 'administrateur']);
    }
}