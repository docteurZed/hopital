<?php

namespace App\Services\Admin;

use App\Models\Billing;
use App\Models\InsuranceAuthorization;
use App\Models\InsuranceBenefitPeriod;
use Illuminate\Validation\ValidationException;

class InsuranceCoverageService
{
    public function reserveForBilling(Billing $billing): array
    {
        if (!$billing->insurance_id || (float) $billing->insurance_amount <= 0) {
            return ['insurance_authorization_id' => null, 'insurance_benefit_period_id' => null];
        }

        $billing->loadMissing(['visit.patient', 'items.prestationUnitPrice']);
        $amount = (float) $billing->insurance_amount;
        $today = now()->toDateString();
        $requiresAuthorization = $billing->items->contains(
            fn ($item) => (bool) $item->prestationUnitPrice?->requires_prior_authorization,
        );

        $authorization = null;
        if ($requiresAuthorization) {
            $authorization = InsuranceAuthorization::query()
                ->where('insurance_id', $billing->insurance_id)
                ->where('patient_id', $billing->visit->patient_id)
                ->where('status', 'approved')
                ->where(fn ($query) => $query->whereNull('valid_from')->orWhere('valid_from', '<=', $today))
                ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $today))
                ->lockForUpdate()
                ->orderBy('valid_until')
                ->first();

            if (!$authorization || (float) $authorization->approved_amount - (float) $authorization->consumed_amount < $amount) {
                throw ValidationException::withMessages(['insurance_authorization' => ['Une entente préalable approuvée avec un montant disponible est requise.']]);
            }

            $authorization->increment('consumed_amount', $amount);
        }

        $benefit = InsuranceBenefitPeriod::query()
            ->where('insurance_id', $billing->insurance_id)
            ->where('patient_id', $billing->visit->patient_id)
            ->where('period_starts_on', '<=', $today)
            ->where('period_ends_on', '>=', $today)
            ->lockForUpdate()
            ->first();

        if ($benefit) {
            if ((float) $benefit->ceiling_amount - (float) $benefit->used_amount < $amount) {
                throw ValidationException::withMessages(['insurance_ceiling' => ['Le plafond de couverture disponible est insuffisant.']]);
            }
            $benefit->increment('used_amount', $amount);
        }

        return ['insurance_authorization_id' => $authorization?->id, 'insurance_benefit_period_id' => $benefit?->id];
    }

    public function releaseForBilling(Billing $billing): void
    {
        $amount = (float) $billing->insurance_amount;
        if ($amount <= 0) return;
        if ($billing->insurance_authorization_id) InsuranceAuthorization::query()->whereKey($billing->insurance_authorization_id)->decrement('consumed_amount', $amount);
        if ($billing->insurance_benefit_period_id) InsuranceBenefitPeriod::query()->whereKey($billing->insurance_benefit_period_id)->decrement('used_amount', $amount);
    }
}