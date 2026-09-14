<?php

namespace App\Services\Admin;

use App\Models\ConsumableStock;
use App\Models\PharmacyStock;
use App\Models\StockMovement;
use App\Models\User;

class StockMovementService
{
    public function recordPharmacy(PharmacyStock $stock, string $type, float $before, float $after, ?User $user = null, ?object $reference = null, ?string $reason = null): StockMovement
    {
        return StockMovement::query()->create(['pharmacy_stock_id' => $stock->id, 'movement_type' => $type, 'quantity' => round($after - $before, 2), 'quantity_before' => $before, 'quantity_after' => $after, 'reference_type' => $reference ? $reference::class : null, 'reference_id' => $reference?->id, 'reason' => $reason, 'recorded_by' => $user?->id, 'occurred_at' => now()]);
    }

    public function recordConsumable(ConsumableStock $stock, string $type, float $before, float $after, ?User $user = null, ?object $reference = null, ?string $reason = null): StockMovement
    {
        return StockMovement::query()->create(['consumable_stock_id' => $stock->id, 'movement_type' => $type, 'quantity' => round($after - $before, 2), 'quantity_before' => $before, 'quantity_after' => $after, 'reference_type' => $reference ? $reference::class : null, 'reference_id' => $reference?->id, 'reason' => $reason, 'recorded_by' => $user?->id, 'occurred_at' => now()]);
    }
}
