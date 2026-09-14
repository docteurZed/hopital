<?php

namespace App\Services\Admin;

use App\Enums\OrderItemWorkflowStatusEnum;
use App\Enums\OrderPriorityEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\ModuleTypeEnum;
use App\Enums\PrestationTypeEnum;
use App\Enums\UnitTypeEnum;
use App\Enums\VisitStatusEnum;
use App\Models\Dispensation;
use App\Models\Order;
use App\Models\PharmacyStock;
use App\Models\Prestation;
use App\Models\PrestationUnit;
use App\Models\Prescription;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyWorkflowService
{
    public function prescriptions(array $filters = [], ?User $user = null): LengthAwarePaginator
    {
        $query = Prescription::query()
            ->with([
                'visit.patient',
                'order',
                'prescriber',
                'items.medication.brand',
                'items.medication.dci',
                'items.medication.form',
                'items.medication.route',
                'items.orderItem.billingItems',
                'dispensations.items.pharmacyStock.medication',
            ])
            ->latest();
        $this->scopeToUserUnits($query, $user, 'order');

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($inner) use ($search) {
                $inner->where('id', is_numeric($search) ? (int) $search : 0)
                    ->orWhereHas('visit.patient', function ($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('reference', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function dispensations(array $filters = [], ?User $user = null): LengthAwarePaginator
    {
        $query = Dispensation::query()
            ->with([
                'prescription',
                'visit.patient',
                'dispenser',
                'items.prescriptionItem.medication.brand',
                'items.prescriptionItem.medication.dci',
                'items.prescriptionItem.medication.form',
                'items.prescriptionItem.medication.route',
                'items.pharmacyStock.medication.brand',
                'items.pharmacyStock.medication.dci',
            ])
            ->latest('dispensed_at');
        $this->scopeToUserUnits($query, $user, 'visit.orders');

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($inner) use ($search) {
                $inner->where('id', is_numeric($search) ? (int) $search : 0)
                    ->orWhere('prescription_id', is_numeric($search) ? (int) $search : 0)
                    ->orWhereHas('visit.patient', function ($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('reference', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function createPrescription(array $data, User $user): Prescription
    {
        return DB::transaction(function () use ($data, $user) {
            $items = $data['items'] ?? [];
            $pharmacyPrestationUnit = $this->defaultMedicationDispensationPrestationUnit();
            $visit = \App\Models\Visit::query()->findOrFail((int) $data['visit_id']);

            $prescription = Prescription::query()->create([
                'visit_id' => $visit->id,
                'order_id' => $data['order_id'] ?? null,
                'prescribed_by' => $user->id,
                'prescribed_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $order = Order::query()->create([
                'visit_id' => $visit->id,
                'encounter_id' => $visit->encounter_id,
                'unit_id' => $pharmacyPrestationUnit->unit_id,
                'priority' => OrderPriorityEnum::ROUTINE->value,
                'status' => OrderStatusEnum::REQUESTED->value,
                'notes' => 'Prescription pharmacie #' . $prescription->id,
            ]);

            foreach ($items as $item) {
                $prescriptionItem = $prescription->items()->create([
                    'medication_id' => $item['medication_id'] ?? null,
                    'medication_name' => $item['medication_name'] ?? null,
                    'quantity' => (float) ($item['quantity'] ?? 1),
                    'dosage' => $item['dosage'] ?? null,
                    'frequency' => $item['frequency'] ?? null,
                    'duration' => $item['duration'] ?? null,
                    'instructions' => $item['instructions'] ?? null,
                ]);

                $order->items()->create([
                    'encounter_id' => $order->encounter_id,
                    'prestation_unit_id' => $pharmacyPrestationUnit->id,
                    'prescription_item_id' => $prescriptionItem->id,
                    'workflow_status' => OrderItemWorkflowStatusEnum::WAITING_PAYMENT->value,
                    'notes' => trim(implode(' ', array_filter([
                        $prescriptionItem->medication_name,
                        $prescriptionItem->dosage,
                        $prescriptionItem->frequency,
                        $prescriptionItem->duration,
                    ]))) ?: null,
                ]);
            }

            $prescription->visit()->where('status', VisitStatusEnum::WAITING->value)->update([
                'status' => VisitStatusEnum::IN_PROGRESS->value,
            ]);

            return $prescription->fresh([
                'visit.patient',
                'order',
                'prescriber',
                'items.medication',
            ]);
        });
    }

    public function stocks(array $filters = [], ?User $user = null): LengthAwarePaginator
    {
        $query = PharmacyStock::query()
            ->with(['medication.brand', 'medication.dci', 'unit'])
            ->orderBy('expiry_date');
        if ($user && !$user->hasAnyRole(['super_administrateur', 'administrateur'])) $query->whereIn('unit_id', $user->units()->pluck('units.id'));

        if (!empty($filters['medication_id'])) {
            $query->where('medication_id', (int) $filters['medication_id']);
        }

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', (int) $filters['unit_id']);
        }

        if (!empty($filters['low_stock'])) {
            $query->where('quantity_on_hand', '<=', 10);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function createStock(array $data, ?User $user = null): PharmacyStock
    {
        $stock = PharmacyStock::query()->create([
            'medication_id' => (int) $data['medication_id'],
            'unit_id' => $data['unit_id'] ?? null,
            'batch_number' => $data['batch_number'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'quantity_on_hand' => (float) ($data['quantity_on_hand'] ?? 0),
            'unit_cost' => (float) ($data['unit_cost'] ?? 0),
            'unit_price' => (float) ($data['unit_price'] ?? 0),
            'received_at' => $data['received_at'] ?? now(),
            'notes' => $data['notes'] ?? null,
        ]);
        app(StockMovementService::class)->recordPharmacy($stock, 'receipt', 0, (float) $stock->quantity_on_hand, $user, $stock, 'Entrée de stock');

        return $stock->fresh(['medication.brand', 'medication.dci', 'unit']);
    }

    public function updateStock(PharmacyStock $stock, array $data, ?User $user = null): PharmacyStock
    {
        $before = (float) $stock->quantity_on_hand;
        $stock->update([
            'batch_number' => $data['batch_number'] ?? $stock->batch_number,
            'expiry_date' => $data['expiry_date'] ?? $stock->expiry_date,
            'quantity_on_hand' => array_key_exists('quantity_on_hand', $data) ? (float) $data['quantity_on_hand'] : $stock->quantity_on_hand,
            'unit_cost' => array_key_exists('unit_cost', $data) ? (float) $data['unit_cost'] : $stock->unit_cost,
            'unit_price' => array_key_exists('unit_price', $data) ? (float) $data['unit_price'] : $stock->unit_price,
            'notes' => $data['notes'] ?? $stock->notes,
        ]);
        $after = (float) $stock->fresh()->quantity_on_hand;
        if ($before !== $after) {
            app(StockMovementService::class)->recordPharmacy($stock, 'adjustment', $before, $after, $user, $stock, 'Correction manuelle de stock');
        }

        return $stock->fresh(['medication.brand', 'medication.dci', 'unit']);
    }

    private function scopeToUserUnits(\Illuminate\Database\Eloquent\Builder $query, ?User $user, string $relation): void
    {
        if (!$user || $user->hasAnyRole(['super_administrateur', 'administrateur'])) return;
        $query->whereHas($relation, fn ($orderQuery) => $orderQuery->whereIn('unit_id', $user->units()->pluck('units.id')));
    }

    /**
     * Dispense un ou plusieurs medicaments, deja disponibles en stock : deduit le stock et
     * facture immediatement le patient (le medicament est vendu, pas seulement "note" comme
     * prescrit). Si le medicament n'est pas dans la base/le stock du centre, le patient devra
     * l'acheter ailleurs — ce cas n'est pas gere ici (rien n'est cree).
     * Ne necessite pas de prescription existante : `prescription_id` est optionnel, seul
     * `visit_id` (deductible de la prescription si fournie) est obligatoire.
     */
    public function createDispensation(array $data, User $user, BillingService $billingService): Dispensation
    {
        return DB::transaction(function () use ($data, $user, $billingService) {
            $prescription = !empty($data['prescription_id'])
                ? Prescription::query()->with('visit')->findOrFail((int) $data['prescription_id'])
                : null;

            if (!$prescription) {
                throw ValidationException::withMessages([
                    'prescription_id' => ['La délivrance doit être liée à une prescription facturée et payée avant la sortie de stock.'],
                ]);
            }

            $visitId = (int) ($data['visit_id'] ?? $prescription?->visit_id);
            if (!$visitId) {
                throw ValidationException::withMessages([
                    'visit_id' => ['Impossible de determiner la visite du patient.'],
                ]);
            }
            $visit = $prescription?->visit ?? \App\Models\Visit::query()->findOrFail($visitId);

            $dispensation = Dispensation::query()->create([
                'prescription_id' => $prescription?->id,
                'visit_id' => $visit->id,
                'dispensed_by' => $data['dispensed_by'] ?? $user->id,
                'dispensed_at' => $data['dispensed_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach (($data['items'] ?? []) as $item) {
                $quantity = round((float) ($item['quantity_dispensed'] ?? 0), 2);
                if ($quantity <= 0) {
                    continue;
                }

                if (!empty($item['prescription_item_id'])) {
                    $prescriptionItem = \App\Models\PrescriptionItem::query()
                        ->with('orderItem.billingItems')
                        ->findOrFail((int) $item['prescription_item_id']);

                    if ($prescriptionItem->prescription_id !== $prescription->id) {
                        throw ValidationException::withMessages([
                            'items' => ['Chaque ligne délivrée doit appartenir à la prescription sélectionnée.'],
                        ]);
                    }

                    $billingStatus = $prescriptionItem->orderItem?->billing_status;
                    $billingStatus = $billingStatus instanceof \BackedEnum ? $billingStatus->value : $billingStatus;
                    if ($billingStatus !== \App\Enums\BillingStatusEnum::PAID->value) {
                        throw ValidationException::withMessages([
                            'items' => ['Cette prescription doit être facturée et payée avant la délivrance.'],
                        ]);
                    }
                }

                $stock = PharmacyStock::query()->lockForUpdate()->findOrFail((int) $item['pharmacy_stock_id']);

                if ((float) $stock->quantity_on_hand < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => ["Stock insuffisant pour {$stock->medication?->code} (disponible : {$stock->quantity_on_hand})."],
                    ]);
                }

                $before = (float) $stock->quantity_on_hand;
                $stock->decrement('quantity_on_hand', $quantity);

                $dispensation->items()->create([
                    'prescription_item_id' => $item['prescription_item_id'] ?? null,
                    'pharmacy_stock_id' => $stock->id,
                    'quantity_dispensed' => $quantity,
                ]);
                app(StockMovementService::class)->recordPharmacy($stock, 'dispensation', $before, $before - $quantity, $user, $dispensation, 'Délivrance au patient');
            }

            return $dispensation->fresh([
                'prescription',
                'visit.patient',
                'dispenser',
                'items.prescriptionItem.medication',
                'items.pharmacyStock.medication.brand',
                'items.pharmacyStock.medication.dci',
            ]);
        });
    }

    private function defaultMedicationDispensationPrestationUnit(): PrestationUnit
    {
        $pharmacy = Unit::query()->firstOrCreate(
            ['code' => 'PHARM'],
            [
                'name' => 'Pharmacie',
                'type' => UnitTypeEnum::MEDICO_TECHNIQUE,
                'description' => 'Unité de dispensation des médicaments et consommables.',
                'is_active' => true,
            ],
        );

        $dispensation = Prestation::query()->firstOrCreate(
            ['code' => 'PHARM-DISP-MED'],
            [
                'name' => 'Dispensation de médicament',
                'type' => PrestationTypeEnum::AUTRE,
                'module_type' => ModuleTypeEnum::NONE,
                'description' => 'Prestation technique par défaut utilisée pour rattacher les prescriptions de médicaments aux commandes de visite.',
                'is_active' => true,
            ],
        );

        return PrestationUnit::query()->firstOrCreate([
            'prestation_id' => $dispensation->id,
            'unit_id' => $pharmacy->id,
        ], [
            'validity' => null,
        ])->load(['prestation', 'unit']);
    }
}
