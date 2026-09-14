<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsumableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'category' => $this->category,
            'unit' => $this->unit,
            'is_active' => (bool) $this->is_active,
            'total_quantity_on_hand' => $this->total_quantity_on_hand !== null ? (float) $this->total_quantity_on_hand : 0.0,
            'stocks' => $this->when($this->relationLoaded('stocks'), function () {
                return $this->stocks->map(fn ($stock) => [
                    'id' => $stock->id,
                    'batch_number' => $stock->batch_number,
                    'expiry_date' => $stock->expiry_date?->format('Y-m-d'),
                    'quantity_on_hand' => (float) $stock->quantity_on_hand,
                    'unit_cost' => (float) $stock->unit_cost,
                    'unit_price' => (float) $stock->unit_price,
                    'received_at' => $stock->received_at?->format('Y-m-d H:i:s'),
                    'notes' => $stock->notes,
                ])->values();
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
