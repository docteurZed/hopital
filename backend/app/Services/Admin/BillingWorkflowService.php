<?php

namespace App\Services\Admin;

use App\Enums\BillingDocumentStatusEnum;
use App\Enums\BillingStatusEnum;
use App\Enums\PaymentPayerTypeEnum;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PrestationUnitPrice;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingWorkflowService
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = Billing::query()
            ->with([
                'visit.patient',
                'items.orderItem.prestationUnit.prestation',
                'items.orderItem.prestationUnit.unit',
                'items.insurance',
                'payments.allocations',
            ])
            ->latest();

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function find(int $billingId): Billing
    {
        return Billing::query()
            ->with([
                'visit.patient.insurances',
                'items.orderItem.prestationUnit.prestation',
                'items.orderItem.prestationUnit.unit',
                'items.insurance',
                'items.paymentAllocations.payment',
                'payments.allocations.billingItem',
                'creator',
            ])
            ->findOrFail($billingId);
    }

    public function generateFromVisit(Visit $visit, User $user, array $data = []): Billing
    {
        return DB::transaction(function () use ($visit, $user, $data) {
            $context = (string) ($data['context'] ?? 'unique');
            $notes = $data['notes'] ?? null;

            $existing = Billing::query()
                ->where('visit_id', $visit->id)
                ->whereIn('status', [
                    BillingDocumentStatusEnum::DRAFT->value,
                    BillingDocumentStatusEnum::ISSUED->value,
                    BillingDocumentStatusEnum::PARTIALLY_PAID->value,
                ])
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'visit_id' => ['Une facture active existe deja pour cette visite.'],
                ]);
            }

            $visit->loadMissing([
                'patient.insurances' => fn ($query) => $query->wherePivot('is_active', true),
                'orders.items.prestationUnit',
            ]);

            $items = $visit->orders
                ->flatMap(fn ($order) => $order->items)
                ->filter(fn (OrderItem $item) => $item->workflow_status?->value !== 'cancelled' && $item->billingItems()->count() === 0)
                ->values();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'visit_id' => ['Aucun item facturable disponible pour cette visite.'],
                ]);
            }

            $billing = Billing::query()->create([
                'visit_id' => $visit->id,
                'status' => BillingDocumentStatusEnum::DRAFT->value,
                'issued_at' => null,
                'total_amount' => 0,
                'patient_amount' => 0,
                'insurance_amount' => 0,
                'paid_amount' => 0,
                'balance_due' => 0,
                'created_by' => $user->id,
                'notes' => $notes,
            ]);

            [$insuranceId] = $this->resolvePrimaryInsurance($visit);

            foreach ($items as $orderItem) {
                $pricing = $this->resolvePricing((int) $orderItem->prestation_unit_id, $insuranceId, $context);
                $quantity = (float) $orderItem->quantity;
                $unitPrice = $pricing?->price !== null ? (float) $pricing->price : 0.0;
                $gross = round($quantity * $unitPrice, 2);

                [$insuranceAmount, $insuranceRate] = $this->computeInsuranceShare(
                    $gross,
                    $insuranceId,
                    $pricing
                );

                $patientAmount = round(max($gross - $insuranceAmount, 0), 2);

                $billingItem = $billing->items()->create([
                    'order_item_id' => $orderItem->id,
                    'prestation_unit_price_id' => $pricing?->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'gross_amount' => $gross,
                    'insurance_id' => $insuranceAmount > 0 ? $insuranceId : null,
                    'insurance_rate' => $insuranceRate,
                    'insurance_amount' => $insuranceAmount,
                    'patient_amount' => $patientAmount,
                    'status' => BillingStatusEnum::UNPAID->value,
                ]);

                $orderItem->update([
                    'billing_status' => $billingItem->status,
                ]);
            }

            $this->refreshBillingAmounts($billing);

            return $this->find($billing->id);
        });
    }

    public function issue(Billing $billing): Billing
    {
        return DB::transaction(function () use ($billing) {
            $billing->refresh();

            if ((float) $billing->total_amount <= 0) {
                throw ValidationException::withMessages([
                    'billing' => ['Impossible d emettre une facture vide.'],
                ]);
            }

            $billing->update([
                'status' => BillingDocumentStatusEnum::ISSUED->value,
                'issued_at' => $billing->issued_at ?? now(),
            ]);

            return $this->find($billing->id);
        });
    }

    public function recordPayment(Billing $billing, User $user, array $data): array
    {
        return DB::transaction(function () use ($billing, $user, $data) {
            $billing = $this->find($billing->id);

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Le montant du paiement doit etre positif.'],
                ]);
            }

            $payerType = (string) $data['payer_type'];
            $insuranceId = $data['insurance_id'] ?? null;

            $payment = Payment::query()->create([
                'visit_id' => $billing->visit_id,
                'billing_id' => $billing->id,
                'amount' => $amount,
                'payer_type' => $payerType,
                'insurance_id' => $insuranceId,
                'payment_method' => $data['payment_method'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
                'recorded_by' => $user->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $allocationRows = collect($data['allocations'] ?? []);
            $remaining = $amount;

            if ($allocationRows->isNotEmpty()) {
                foreach ($allocationRows as $row) {
                    $billingItem = $billing->items->firstWhere('id', (int) ($row['billing_item_id'] ?? 0));
                    if (!$billingItem) {
                        continue;
                    }

                    $requested = round((float) ($row['allocated_amount'] ?? 0), 2);
                    if ($requested <= 0) {
                        continue;
                    }

                    $maxAllocatable = min($requested, $remaining, $this->remainingForPayer($billingItem, $payerType, $insuranceId));
                    if ($maxAllocatable <= 0) {
                        continue;
                    }

                    $payment->allocations()->create([
                        'billing_item_id' => $billingItem->id,
                        'allocated_amount' => $maxAllocatable,
                    ]);

                    $remaining = round($remaining - $maxAllocatable, 2);
                    if ($remaining <= 0) {
                        break;
                    }
                }
            }

            if ($remaining > 0) {
                $orderedItems = $billing->items->sortBy('id')->values();
                foreach ($orderedItems as $billingItem) {
                    $available = min($remaining, $this->remainingForPayer($billingItem, $payerType, $insuranceId));
                    if ($available <= 0) {
                        continue;
                    }

                    $payment->allocations()->create([
                        'billing_item_id' => $billingItem->id,
                        'allocated_amount' => $available,
                    ]);

                    $remaining = round($remaining - $available, 2);
                    if ($remaining <= 0) {
                        break;
                    }
                }
            }

            $billing->refresh()->loadMissing('items.orderItem');
            $this->refreshBillingAmounts($billing);
            $this->refreshBillingItemStatuses($billing);

            $payload = [
                'payment' => $payment->fresh(['allocations.billingItem', 'insurance', 'recorder']),
                'billing' => $this->find($billing->id),
                'allocated_amount' => round($amount - $remaining, 2),
                'advance_amount' => max($remaining, 0),
            ];

            return $payload;
        });
    }

    public function paymentHistory(array $filters = []): LengthAwarePaginator
    {
        $query = Payment::query()
            ->with(['billing.visit.patient', 'allocations.billingItem.orderItem', 'insurance', 'recorder'])
            ->latest('paid_at');

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        if (!empty($filters['billing_id'])) {
            $query->where('billing_id', (int) $filters['billing_id']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    private function resolvePrimaryInsurance(Visit $visit): array
    {
        $today = now()->toDateString();

        $insurance = $visit->patient?->insurances
            ?->filter(function ($insurance) use ($today) {
                $validFrom = $insurance->pivot?->valid_from;
                $validUntil = $insurance->pivot?->valid_until;

                $fromOk = $validFrom === null || $validFrom <= $today;
                $untilOk = $validUntil === null || $validUntil >= $today;

                return (bool) ($insurance->pivot?->is_active ?? false) && $fromOk && $untilOk;
            })
            ->sortByDesc(fn ($insurance) => (int) ($insurance->pivot?->is_primary ?? false))
            ->first();

        return [$insurance?->id, $insurance];
    }

    private function resolvePricing(int $prestationUnitId, ?int $insuranceId, string $context): ?PrestationUnitPrice
    {
        $contexts = array_values(array_unique([$context, 'unique']));

        if ($insuranceId) {
            $insurancePrice = PrestationUnitPrice::query()
                ->where('prestation_unit_id', $prestationUnitId)
                ->where('insurance_id', $insuranceId)
                ->whereIn('context', $contexts)
                ->orderByRaw("CASE WHEN context = ? THEN 0 ELSE 1 END", [$context])
                ->first();

            if ($insurancePrice) {
                return $insurancePrice;
            }
        }

        $basePrice = PrestationUnitPrice::query()
            ->where('prestation_unit_id', $prestationUnitId)
            ->whereNull('insurance_id')
            ->whereIn('context', $contexts)
            ->orderByRaw("CASE WHEN context = ? THEN 0 ELSE 1 END", [$context])
            ->first();

        if ($basePrice) {
            return $basePrice;
        }

        return PrestationUnitPrice::query()
            ->where('prestation_unit_id', $prestationUnitId)
            ->latest('id')
            ->first();
    }

    private function computeInsuranceShare(float $gross, ?int $insuranceId, ?PrestationUnitPrice $pricing): array
    {
        if (!$insuranceId || !$pricing || (int) ($pricing->insurance_id ?? 0) !== $insuranceId) {
            return [0.0, 0.0];
        }

        $coverageType = $pricing->coverage_type;
        $coverageValue = (float) ($pricing->coverage_value ?? 0);

        if ($coverageType === 'percentage') {
            $insuranceAmount = round(($gross * $coverageValue) / 100, 2);
            return [min($insuranceAmount, $gross), $coverageValue];
        }

        if ($coverageType === 'fixed_amount') {
            $insuranceAmount = min(round($coverageValue, 2), $gross);
            $rate = $gross > 0 ? round(($insuranceAmount / $gross) * 100, 2) : 0;
            return [$insuranceAmount, $rate];
        }

        return [0.0, 0.0];
    }

    private function refreshBillingAmounts(Billing $billing): void
    {
        $billing->loadMissing(['items.paymentAllocations']);

        $totalAmount = (float) $billing->items->sum(fn (BillingItem $item) => (float) $item->gross_amount);
        $patientAmount = (float) $billing->items->sum(fn (BillingItem $item) => (float) $item->patient_amount);
        $insuranceAmount = (float) $billing->items->sum(fn (BillingItem $item) => (float) $item->insurance_amount);
        $paidAmount = (float) $billing->items->sum(fn (BillingItem $item) => (float) $item->paymentAllocations->sum('allocated_amount'));

        $balance = round(max($totalAmount - $paidAmount, 0), 2);

        $status = BillingDocumentStatusEnum::ISSUED->value;
        if ($paidAmount <= 0) {
            $status = $billing->status === BillingDocumentStatusEnum::DRAFT ? BillingDocumentStatusEnum::DRAFT->value : BillingDocumentStatusEnum::ISSUED->value;
        } elseif ($balance <= 0) {
            $status = BillingDocumentStatusEnum::PAID->value;
        } else {
            $status = BillingDocumentStatusEnum::PARTIALLY_PAID->value;
        }

        $billing->update([
            'total_amount' => round($totalAmount, 2),
            'patient_amount' => round($patientAmount, 2),
            'insurance_amount' => round($insuranceAmount, 2),
            'paid_amount' => round($paidAmount, 2),
            'balance_due' => $balance,
            'status' => $status,
            'issued_at' => $status !== BillingDocumentStatusEnum::DRAFT->value ? ($billing->issued_at ?? now()) : $billing->issued_at,
        ]);
    }

    private function refreshBillingItemStatuses(Billing $billing): void
    {
        $billing->loadMissing('items.paymentAllocations', 'items.orderItem');

        foreach ($billing->items as $billingItem) {
            $allocated = (float) $billingItem->paymentAllocations->sum('allocated_amount');
            $gross = (float) $billingItem->gross_amount;

            $status = BillingStatusEnum::UNPAID->value;
            if ($gross <= 0) {
                $status = BillingStatusEnum::EXEMPTED->value;
            } elseif ($allocated <= 0) {
                $status = BillingStatusEnum::UNPAID->value;
            } elseif ($allocated >= $gross) {
                $status = BillingStatusEnum::PAID->value;
            } else {
                $status = BillingStatusEnum::PARTIALLY_PAID->value;
            }

            $billingItem->update(['status' => $status]);
            $billingItem->orderItem?->update(['billing_status' => $status]);
        }
    }

    private function remainingForPayer(BillingItem $item, string $payerType, ?int $insuranceId = null): float
    {
        $item->loadMissing('paymentAllocations.payment');

        $allocatedByPatient = (float) $item->paymentAllocations
            ->filter(fn ($alloc) => in_array($alloc->payment?->payer_type?->value ?? $alloc->payment?->payer_type, [
                PaymentPayerTypeEnum::PATIENT->value,
                PaymentPayerTypeEnum::OTHER->value,
            ], true))
            ->sum('allocated_amount');

        $allocatedByInsurance = (float) $item->paymentAllocations
            ->filter(function ($alloc) use ($insuranceId) {
                $payer = $alloc->payment?->payer_type?->value ?? $alloc->payment?->payer_type;
                if ($payer !== PaymentPayerTypeEnum::INSURANCE->value) {
                    return false;
                }

                if ($insuranceId === null) {
                    return true;
                }

                return (int) ($alloc->payment?->insurance_id ?? 0) === $insuranceId;
            })
            ->sum('allocated_amount');

        if ($payerType === PaymentPayerTypeEnum::INSURANCE->value) {
            if ($insuranceId !== null && (int) ($item->insurance_id ?? 0) !== $insuranceId) {
                return 0;
            }
            return round(max((float) $item->insurance_amount - $allocatedByInsurance, 0), 2);
        }

        if ($payerType === PaymentPayerTypeEnum::PATIENT->value) {
            return round(max((float) $item->patient_amount - $allocatedByPatient, 0), 2);
        }

        $totalAllocated = (float) $item->paymentAllocations->sum('allocated_amount');
        return round(max((float) $item->gross_amount - $totalAllocated, 0), 2);
    }
}
