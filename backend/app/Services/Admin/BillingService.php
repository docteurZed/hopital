<?php

namespace App\Services\Admin;

use App\Enums\BillingDocumentStatusEnum;
use App\Enums\BillingStatusEnum;
use App\Enums\PaymentPayerTypeEnum;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PharmacyStock;
use App\Models\PrestationUnitPrice;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    private readonly ?PricingService $pricingService;
    private readonly AuditLogService $auditLog;

    public function __construct(?PricingService $pricingService = null, ?AuditLogService $auditLog = null)
    {
        $this->pricingService = $pricingService ?? new PricingService();
        $this->auditLog = $auditLog ?? new AuditLogService();
    }

    public function paginate(array $filters = [], ?User $user = null): LengthAwarePaginator
    {
        $query = $this->filteredBillingsQuery($filters)
            ->with([
                'visit.patient',
                'items.orderItem.prestationUnit.prestation',
                'items.orderItem.prestationUnit.unit',
                'items.orderItem.prescriptionItem.medication.brand',
                'items.orderItem.prescriptionItem.medication.dci',
                'items.prestationUnitPrice',
                'items.insurance',
                'payments.allocations',
            ])
            ->latest();

        if ($user && !$this->isAdministrator($user)) {
            $query->where('created_by', $user->id);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function stats(array $filters = [], ?User $user = null): array
    {
        $query = $this->filteredBillingsQuery($filters);
        if ($user && !$this->isAdministrator($user)) {
            $query->where('created_by', $user->id);
        }

        $counts = $query
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'all' => (int) $counts->sum(),
            'draft' => (int) ($counts[BillingDocumentStatusEnum::DRAFT->value] ?? 0),
            'issued' => (int) ($counts[BillingDocumentStatusEnum::ISSUED->value] ?? 0) + (int) ($counts[BillingDocumentStatusEnum::PARTIALLY_PAID->value] ?? 0),
            'paid' => (int) ($counts[BillingDocumentStatusEnum::PAID->value] ?? 0),
            'cancelled' => (int) ($counts[BillingDocumentStatusEnum::CANCELLED->value] ?? 0),
        ];
    }

    private function filteredBillingsQuery(array $filters = []): \Illuminate\Database\Eloquent\Builder
    {
        $query = Billing::query();

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($outer) use ($search) {
                $outer->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('visit.patient', fn ($q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    public function find(int $billingId): Billing
    {
        return Billing::query()
            ->with([
                'visit.patient.insurances',
                'items.orderItem.prestationUnit.prestation',
                'items.orderItem.prestationUnit.unit',
                'items.orderItem.prescriptionItem.medication.brand',
                'items.orderItem.prescriptionItem.medication.dci',
                'items.prestationUnitPrice',
                'items.insurance',
                'items.paymentAllocations.payment',
                'payments.allocations.billingItem',
                'creator',
            ])
            ->findOrFail($billingId);
    }

    public function canAccess(Billing $billing, User $user): bool
    {
        return $this->isAdministrator($user) || (int) $billing->created_by === (int) $user->id;
    }

    public function generateFromVisit(Visit $visit, User $user, array $data = []): Billing
    {
        return DB::transaction(function () use ($visit, $user, $data) {
            $context = (string) ($data['context'] ?? 'unique');
            $notes = $data['notes'] ?? null;
            $requestedItemIds = collect($data['order_item_ids'] ?? [])->map(fn ($id) => (int) $id);

            $visit->loadMissing([
                'patient.insurances' => fn ($query) => $query->wherePivot('is_active', true),
                'orders.items.prestationUnit',
                'orders.items.prescriptionItem.medication.brand',
                'orders.items.prescriptionItem.medication.dci',
            ]);

            $items = $visit->orders
                ->flatMap(fn ($order) => $order->items)
                ->when($requestedItemIds->isNotEmpty(),
                    fn ($items) => $items->filter(
                        fn (OrderItem $item) => $requestedItemIds->contains($item->id)
                        )
                    )
                ->filter(fn (OrderItem $item) 
                    => $item->workflow_status?->value !== 'cancelled'
                        && $item->billingItems()
                            ->whereHas('billing', fn ($query) => $query->where('status', '!=', BillingDocumentStatusEnum::CANCELLED->value))
                            ->count() === 0
                )
                ->values();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'visit_id' => ['Aucun item facturable disponible pour cette visite.'],
                ]);
            }

            // L'assurance a appliquer est choisie explicitement par l'utilisateur pour
            // cette facture (le patient peut aussi choisir de regler sans assurance).
            $insuranceId = $this->resolveSelectedInsurance($visit, $data['insurance_id'] ?? null);

            $itemsPricing = $items->mapWithKeys(function (OrderItem $item) use ($insuranceId, $context) {
                if ($item->prescription_item_id) {
                    return [$item->id => null];
                }

                return [$item->id => $this->resolvePricing((int) $item->prestation_unit_id, $insuranceId, $context)];
            });

            $unpricedItems = $items->filter(fn (OrderItem $item) => $item->prescription_item_id
                ? $this->resolveMedicationUnitPrice($item) === null
                : $itemsPricing->get($item->id) === null);
            if ($unpricedItems->isNotEmpty()) {
                $names = $unpricedItems
                    ->map(fn (OrderItem $item) => $this->orderItemBillingLabel($item))
                    ->unique()
                    ->implode(', ');

                throw ValidationException::withMessages([
                    'order_item_ids' => ["Aucun tarif configuré pour : {$names}. Configurez un prix avant de facturer."],
                ]);
            }

            // Chaque appel genere une facture distincte : une visite peut avoir plusieurs
            // factures couvrant des sous-ensembles d'items differents (paiement echelonne).
            $billing = Billing::query()->create([
                    'visit_id' => $visit->id,
                    'insurance_id' => $insuranceId,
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

            foreach ($items as $orderItem) {
                $pricing = $itemsPricing->get($orderItem->id);
                $isMedication = (bool) $orderItem->prescription_item_id;
                $quantity = $isMedication ? (float) ($orderItem->prescriptionItem?->quantity ?? 1) : 1.0;
                $unitPrice = $isMedication
                    ? (float) $this->resolveMedicationUnitPrice($orderItem)
                    : ($pricing?->price !== null ? (float) $pricing->price : 0.0);
                $gross = round($quantity * $unitPrice, 2);

                [$insuranceAmount, $insuranceRate] = $isMedication
                    ? [0.0, 0.0]
                    : $this->computeInsuranceShare($gross, $insuranceId, $pricing);

                $patientAmount = round(max($gross - $insuranceAmount, 0), 2);

                $billingItem = $billing->items()->create([
                    'order_item_id' => $orderItem->id,
                    'medication_id' => $orderItem->prescriptionItem?->medication_id,
                    'prestation_unit_price_id' => $pricing?->id,
                    'label' => $this->orderItemBillingLabel($orderItem),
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

            $this->auditLog->record($user, 'billing.generated', $billing, [
                'patient_id' => $visit->patient_id,
                'visit_id' => $visit->id,
            ], [], $billing->only(['status', 'total_amount', 'patient_amount', 'insurance_amount', 'balance_due']));

            return $this->find($billing->id);
        });
    }

    /**
     * Facture un produit (medicament dispense, consommable delivre...) qui n'est pas rattache
     * a un order_item clinique. Reutilise/complete la facture brouillon de la visite si elle
     * existe deja, sinon en cree une nouvelle. L'assurance n'est pas geree ici : le patient
     * regle l'integralite du montant (a affiner plus tard si besoin de couverture pharmacie).
     */
    public function chargeProduct(Visit $visit, User $user, array $line): BillingItem
    {
        return DB::transaction(function () use ($visit, $user, $line) {
            $billing = Billing::query()
                ->where('visit_id', $visit->id)
                ->where('status', BillingDocumentStatusEnum::DRAFT->value)
                ->first();

            if (!$billing) {
                $billing = Billing::query()->create([
                    'visit_id' => $visit->id,
                    'status' => BillingDocumentStatusEnum::DRAFT->value,
                    'total_amount' => 0,
                    'patient_amount' => 0,
                    'insurance_amount' => 0,
                    'paid_amount' => 0,
                    'balance_due' => 0,
                    'created_by' => $user->id,
                ]);
            }

            $quantity = round((float) ($line['quantity'] ?? 1), 2);
            $unitPrice = round((float) ($line['unit_price'] ?? 0), 2);
            $gross = round($quantity * $unitPrice, 2);

            $billingItem = $billing->items()->create([
                'medication_id' => $line['medication_id'] ?? null,
                'consumable_id' => $line['consumable_id'] ?? null,
                'label' => $line['label'] ?? 'Produit',
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'gross_amount' => $gross,
                'insurance_amount' => 0,
                'patient_amount' => $gross,
                'status' => BillingStatusEnum::UNPAID->value,
            ]);

            $this->refreshBillingAmounts($billing);

            return $billingItem->fresh(['billing']);
        });
    }

    public function cancel(Billing $billing, User $user, string $reason): Billing
    {
        if ((float) $billing->paid_amount > 0) {
            throw ValidationException::withMessages([
                'billing' => ['Impossible d\'annuler une facture avec des paiements enregistrés, procédez à un remboursement d\'abord.'],
            ]);
        }

        if (($billing->status?->value ?? $billing->status) === BillingDocumentStatusEnum::CANCELLED->value) {
            throw ValidationException::withMessages([
                'billing' => ['Cette facture est déjà annulée.'],
            ]);
        }

        return DB::transaction(function () use ($billing, $user, $reason) {
            $billing->load('items.orderItem');
            $oldValues = $billing->only(['status', 'cancelled_at', 'cancelled_by', 'cancellation_reason']);
            if ($billing->issued_at !== null) app(InsuranceCoverageService::class)->releaseForBilling($billing);
            $billing->update([
                'status' => BillingDocumentStatusEnum::CANCELLED->value,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancellation_reason' => $reason,
            ]);

            foreach ($billing->items as $item) {
                $item->orderItem?->update(['billing_status' => null]);
            }

            if ($billing->issued_at !== null) {
                app(AccountingService::class)->reverseBilling($billing, $user);
            }

            $this->auditLog->record($user, 'billing.cancelled', $billing, [
                'visit_id' => $billing->visit_id,
                'patient_id' => $billing->visit?->patient_id,
            ], $oldValues, $billing->only(['status', 'cancelled_at', 'cancelled_by', 'cancellation_reason']));

            return $this->find($billing->id);
        });
    }

    public function issue(Billing $billing, ?User $user = null): Billing
    {
        return DB::transaction(function () use ($billing, $user) {
            $billing->refresh();

            if ((float) $billing->total_amount <= 0) {
                throw ValidationException::withMessages([
                    'billing' => ['Impossible d emettre une facture vide.'],
                ]);
            }

            $coverageReservation = ($billing->status?->value ?? $billing->status) === BillingDocumentStatusEnum::DRAFT->value
                ? app(InsuranceCoverageService::class)->reserveForBilling($billing)
                : [];

            $billing->update([
                'status' => BillingDocumentStatusEnum::ISSUED->value,
                'issued_at' => $billing->issued_at ?? now(),
                ...$coverageReservation,
            ]);

            if ($user) {
                app(AccountingService::class)->postBilling($billing, $user);
                $this->auditLog->record($user, 'billing.issued', $billing, [
                    'visit_id' => $billing->visit_id,
                    'patient_id' => $billing->visit?->patient_id,
                ], [], $billing->only(['status', 'issued_at', 'total_amount']));
            }

            return $this->find($billing->id);
        });
    }

    public function recordPayment(Billing $billing, User $user, array $data): array
    {
        return app(PaymentService::class)->recordPayment($this, $billing, $user, $data);
    }

    public function paymentHistory(array $filters = [], ?User $user = null): LengthAwarePaginator
    {
        $query = Payment::query()
            ->with(['billing.visit.patient', 'visit.patient', 'allocations.billingItem.orderItem', 'insurance', 'recorder'])
            ->latest('paid_at');

        if ($user && !$this->isAdministrator($user)) {
            $query->whereHas('billing', fn ($billingQuery) => $billingQuery->where('created_by', $user->id));
        }

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        if (!empty($filters['billing_id'])) {
            $query->where('billing_id', (int) $filters['billing_id']);
        }

        if (!empty($filters['payer_type'])) {
            $query->where('payer_type', $filters['payer_type']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($outer) use ($search) {
                $outer->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('visit.patient', fn ($q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"));
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }
    
    private function isAdministrator(User $user): bool
    {
        return $user->hasAnyRole(['super_administrateur', 'administrateur']);
    }

    private function resolveSelectedInsurance(Visit $visit, ?int $requestedInsuranceId): ?int
    {
        if ($requestedInsuranceId === null) {
            return null;
        }

        $today = now()->toDateString();

        $insurance = $visit->patient?->insurances
            ?->first(fn ($insurance) => (int) $insurance->id === $requestedInsuranceId);

        $validFrom = $insurance?->pivot?->valid_from;
        $validUntil = $insurance?->pivot?->valid_until;
        $isValid = $insurance
            && (bool) ($insurance->pivot?->is_active ?? false)
            && ($validFrom === null || $validFrom <= $today)
            && ($validUntil === null || $validUntil >= $today);

        if (!$isValid) {
            throw ValidationException::withMessages([
                'insurance_id' => ['Cette assurance n\'est pas active pour ce patient.'],
            ]);
        }

        return $insurance->id;
    }

    private function resolvePricing(int $prestationUnitId, ?int $insuranceId, string $context): ?PrestationUnitPrice
    {
        if ($context === 'unique') {
            return $this->pricingService->resolvePrice($prestationUnitId, $insuranceId);
        }

        $resolved = $this->pricingService->resolvePrice($prestationUnitId, $insuranceId, now());
        if ($resolved && $resolved->context === $context) {
            return $resolved;
        }

        return $this->pricingService->resolvePrice($prestationUnitId, $insuranceId);
    }

    private function resolveMedicationUnitPrice(OrderItem $orderItem): ?float
    {
        $medicationId = $orderItem->prescriptionItem?->medication_id;
        if (!$medicationId) {
            return null;
        }

        $stock = PharmacyStock::query()
            ->where('medication_id', $medicationId)
            ->where('quantity_on_hand', '>', 0)
            ->orderBy('expiry_date')
            ->first();

        return $stock ? (float) $stock->unit_price : null;
    }

    private function orderItemBillingLabel(OrderItem $orderItem): string
    {
        if ($orderItem->prescription_item_id) {
            $prescriptionItem = $orderItem->prescriptionItem;
            return trim(($prescriptionItem?->medication?->brand?->name ?? $prescriptionItem?->medication?->dci?->name ?? $prescriptionItem?->medication_name ?? 'Médicament')
                . ($prescriptionItem?->dosage ? ' — ' . $prescriptionItem->dosage : ''));
        }

        return trim(
            ($orderItem->prestationUnit?->prestation?->name ?? 'Prestation')
            . ' — '
            . ($orderItem->prestationUnit?->unit?->name ?? '')
        );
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

    public function refreshBillingAmounts(Billing $billing): void
    {
        $billing->loadMissing(['items.paymentAllocations']);

        $totalAmount = (float) $billing->items->sum(fn (BillingItem $item) => (float) $item->gross_amount);
        $patientAmount = (float) $billing->items->sum(fn (BillingItem $item) => (float) $item->patient_amount);
        $insuranceAmount = (float) $billing->items->sum(fn (BillingItem $item) => (float) $item->insurance_amount);
        $paidAmount = (float) $billing->items->sum(fn (BillingItem $item) => (float) $item->paymentAllocations->sum('allocated_amount'));

        $patientPaid = (float) $billing->items->sum(function (BillingItem $item) {
            return (float) $item->paymentAllocations
                ->filter(fn ($allocation) => ($allocation->payment?->payer_type?->value ?? $allocation->payment?->payer_type) === PaymentPayerTypeEnum::PATIENT->value)
                ->sum('allocated_amount');
        });

        $insurancePaid = (float) $billing->items->sum(function (BillingItem $item) {
            return (float) $item->paymentAllocations
                ->filter(fn ($allocation) => ($allocation->payment?->payer_type?->value ?? $allocation->payment?->payer_type) === PaymentPayerTypeEnum::INSURANCE->value)
                ->sum('allocated_amount');
        });

        $balance = round(max($totalAmount - $paidAmount, 0), 2);
        $patientBalanceDue = round(max($patientAmount - $patientPaid, 0), 2);
        $insuranceBalanceDue = round(max($insuranceAmount - $insurancePaid, 0), 2);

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
            'patient_balance_due' => $patientBalanceDue,
            'insurance_balance_due' => $insuranceBalanceDue,
            'status' => $status,
            'issued_at' => $status !== BillingDocumentStatusEnum::DRAFT->value ? ($billing->issued_at ?? now()) : $billing->issued_at,
        ]);
    }

    public function refreshBillingItemStatuses(Billing $billing): void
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

    public function remainingForPayer(BillingItem $item, string $payerType, ?int $insuranceId = null): float
    {
        $item->loadMissing('paymentAllocations.payment');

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

            $totalAllocated = (float) $item->paymentAllocations->sum('allocated_amount');
            $overallRemaining = round(max((float) $item->gross_amount - $totalAllocated, 0), 2);
            $insuranceShareRemaining = round(max((float) $item->insurance_amount - $allocatedByInsurance, 0), 2);

            // L'assurance ne couvre jamais plus que sa part declaree, ni plus que ce qu'il reste a payer.
            return min($insuranceShareRemaining, $overallRemaining);
        }

        // Le patient (ou un tiers) peut regler l'integralite du solde restant d'un item,
        // y compris la part normalement destinee a l'assurance si celle-ci n'a pas encore paye
        // (ex: avance faite par le patient en attendant le remboursement).
        $totalAllocated = (float) $item->paymentAllocations->sum('allocated_amount');
        return round(max((float) $item->gross_amount - $totalAllocated, 0), 2);
    }
}
