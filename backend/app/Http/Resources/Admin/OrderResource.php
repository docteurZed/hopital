<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'visit_id' => $this->visit_id,
            'parent_order_id' => $this->parent_order_id,
            'unit_id' => $this->unit_id,
            'requested_by' => $this->requested_by,
            'reference' => $this->reference,
            'priority' => $this->priority?->value ?? $this->priority,
            'status' => $this->status?->value ?? $this->status,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'unit' => new UnitResource($this->whenLoaded('unit')),
            'requester' => new UserResource($this->whenLoaded('requester')),
        ];
    }
}
