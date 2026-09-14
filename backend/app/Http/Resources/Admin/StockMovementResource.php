<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'movement_type' => $this->movement_type, 'quantity' => (float) $this->quantity, 'quantity_before' => (float) $this->quantity_before, 'quantity_after' => (float) $this->quantity_after, 'reason' => $this->reason, 'occurred_at' => $this->occurred_at, 'pharmacy_stock_id' => $this->pharmacy_stock_id, 'consumable_stock_id' => $this->consumable_stock_id, 'recorder' => new UserResource($this->whenLoaded('recorder'))];
    }
}
