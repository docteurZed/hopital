<?php

namespace App\Services\Admin;

use App\Models\ConsumableIssuance;
use App\Models\ConsumableStock;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsumableStockService
{
    public function paginate(array $filters = [], ?User $user = null): LengthAwarePaginator
    {
        $query = ConsumableStock::query()
            ->with(['consumable', 'unit'])
            ->orderBy('expiry_date');
        if ($user && !$user->hasAnyRole(['super_administrateur', 'administrateur'])) $query->whereIn('unit_id', $user->units()->pluck('units.id'));

        if (!empty($filters['consumable_id'])) {
            $query->where('consumable_id', (int) $filters['consumable_id']);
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

    public function create(array $data, ?User $user = null): ConsumableStock
    {
        $stock = ConsumableStock::query()->create([
            'consumable_id' => (int) $data['consumable_id'],
            'unit_id' => $data['unit_id'] ?? null,
            'batch_number' => $data['batch_number'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'quantity_on_hand' => (float) ($data['quantity_on_hand'] ?? 0),
            'unit_cost' => (float) ($data['unit_cost'] ?? 0),
            'unit_price' => (float) ($data['unit_price'] ?? 0),
            'received_at' => $data['received_at'] ?? now(),
            'notes' => $data['notes'] ?? null,
        ]);
        app(StockMovementService::class)->recordConsumable($stock, 'receipt', 0, (float) $stock->quantity_on_hand, $user, $stock, 'Entrée de stock');

        return $stock->fresh(['consumable', 'unit']);
    }

    public function update(ConsumableStock $stock, array $data, ?User $user = null): ConsumableStock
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
            app(StockMovementService::class)->recordConsumable($stock, 'adjustment', $before, $after, $user, $stock, 'Correction manuelle de stock');
        }

        return $stock->fresh(['consumable', 'unit']);
    }

    /**
     * Delivre des consommables pour un patient (visite en cours) : deduit le stock et facture
     * directement le patient, sans passer par une prescription (usage courant au lit du malade).
     */
    public function issue(Visit $visit, array $data, User $user, BillingService $billingService): ConsumableIssuance
    {
        return DB::transaction(function () use ($visit, $data, $user, $billingService) {
            $issuance = ConsumableIssuance::query()->create([
                'visit_id' => $visit->id,
                'issued_by' => $user->id,
                'issued_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach (($data['items'] ?? []) as $item) {
                $quantity = round((float) ($item['quantity'] ?? 0), 2);
                if ($quantity <= 0) {
                    continue;
                }

                $stock = ConsumableStock::query()->with('consumable')->lockForUpdate()->findOrFail((int) $item['consumable_stock_id']);

                if ((float) $stock->quantity_on_hand < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => ["Stock insuffisant pour {$stock->consumable?->name} (disponible : {$stock->quantity_on_hand})."],
                    ]);
                }

                $before = (float) $stock->quantity_on_hand;
                $stock->decrement('quantity_on_hand', $quantity);

                $issuance->items()->create([
                    'consumable_stock_id' => $stock->id,
                    'quantity' => $quantity,
                    'unit_price' => (float) $stock->unit_price,
                ]);
                app(StockMovementService::class)->recordConsumable($stock, 'issuance', $before, $before - $quantity, $user, $issuance, 'Délivrance au patient');

                $billingService->chargeProduct($visit, $user, [
                    'consumable_id' => $stock->consumable_id,
                    'label' => $stock->consumable?->name ?? 'Consommable',
                    'quantity' => $quantity,
                    'unit_price' => (float) $stock->unit_price,
                ]);
            }

            return $issuance->fresh(['visit.patient', 'issuer', 'items.stock.consumable']);
        });
    }

    public function issuances(array $filters = [], ?User $user = null): LengthAwarePaginator
    {
        $query = ConsumableIssuance::query()
            ->with(['visit.patient', 'issuer', 'items.stock.consumable'])
            ->latest('issued_at');
        if ($user && !$user->hasAnyRole(['super_administrateur', 'administrateur'])) $query->whereHas('visit.orders', fn ($query) => $query->whereIn('unit_id', $user->units()->pluck('units.id')));

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }
}
