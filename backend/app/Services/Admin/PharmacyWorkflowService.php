<?php

namespace App\Services\Admin;

use App\Models\Dispensation;
use App\Models\PharmacyStock;
use App\Models\Prescription;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyWorkflowService
{
    public function prescriptions(array $filters = []): LengthAwarePaginator
    {
        $query = Prescription::query()
            ->with([
                'visit.patient',
                'order',
                'prescriber',
                'items.medication',
                'items.strength',
                'items.route',
                'dispensations.items.pharmacyStock.medication',
            ])
            ->latest();

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function dispensations(array $filters = []): LengthAwarePaginator
    {
        $query = Dispensation::query()
            ->with([
                'prescription.visit.patient',
                'dispenser',
                'items.prescriptionItem.medication',
                'items.pharmacyStock.medication',
            ])
            ->latest('dispensed_at');

        if (!empty($filters['visit_id'])) {
            $query->whereHas('prescription', fn ($q) => $q->where('visit_id', (int) $filters['visit_id']));
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function stocks(array $filters = []): LengthAwarePaginator
    {
        $query = PharmacyStock::query()
            ->with(['unit', 'medication', 'medicationStrength'])
            ->latest();

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', (int) $filters['unit_id']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function createPrescription(array $data, User $user): Prescription
    {
        return DB::transaction(function () use ($data, $user) {
            $items = $data['items'] ?? [];

            $prescription = Prescription::query()->create([
                'visit_id' => (int) $data['visit_id'],
                'order_id' => $data['order_id'] ?? null,
                'prescribed_by' => $data['prescribed_by'] ?? $user->id,
                'prescribed_at' => $data['prescribed_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $prescription->items()->create([
                    'medication_id' => $item['medication_id'] ?? null,
                    'medication_strength_id' => $item['medication_strength_id'] ?? null,
                    'medication_route_id' => $item['medication_route_id'] ?? null,
                    'quantity' => (float) ($item['quantity'] ?? 1),
                    'dosage' => $item['dosage'] ?? null,
                    'frequency' => $item['frequency'] ?? null,
                    'duration' => $item['duration'] ?? null,
                    'instructions' => $item['instructions'] ?? null,
                ]);
            }

            return $prescription->fresh([
                'visit.patient',
                'order',
                'prescriber',
                'items.medication',
                'items.strength',
                'items.route',
            ]);
        });
    }

    public function createDispensation(Prescription $prescription, array $data, User $user): Dispensation
    {
        return DB::transaction(function () use ($prescription, $data, $user) {
            $dispensation = Dispensation::query()->create([
                'prescription_id' => $prescription->id,
                'dispensed_by' => $data['dispensed_by'] ?? $user->id,
                'dispensed_at' => $data['dispensed_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach (($data['items'] ?? []) as $item) {
                $prescriptionItemId = (int) $item['prescription_item_id'];
                $stockId = $item['pharmacy_stock_id'] ?? null;
                $quantity = round((float) ($item['quantity_dispensed'] ?? 0), 2);

                if ($quantity <= 0) {
                    continue;
                }

                $stock = null;
                if ($stockId) {
                    $stock = PharmacyStock::query()->lockForUpdate()->findOrFail((int) $stockId);

                    if ((float) $stock->quantity_on_hand < $quantity) {
                        throw ValidationException::withMessages([
                            'items' => ["Stock insuffisant pour le stock #{$stock->id}."],
                        ]);
                    }

                    $stock->update([
                        'quantity_on_hand' => round((float) $stock->quantity_on_hand - $quantity, 2),
                    ]);

                    StockMovement::query()->create([
                        'pharmacy_stock_id' => $stock->id,
                        'movement_type' => 'out',
                        'quantity' => $quantity,
                        'reference' => 'DSP-' . $dispensation->id,
                        'reason' => 'Dispensation prescription #' . $prescription->id,
                        'performed_by' => $user->id,
                    ]);
                }

                $dispensation->items()->create([
                    'prescription_item_id' => $prescriptionItemId,
                    'pharmacy_stock_id' => $stock?->id,
                    'quantity_dispensed' => $quantity,
                ]);
            }

            return $dispensation->fresh([
                'prescription.visit.patient',
                'dispenser',
                'items.prescriptionItem.medication',
                'items.pharmacyStock.medication',
            ]);
        });
    }
}
