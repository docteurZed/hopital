<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'prestation_unit_id' => $this->prestation_unit_id,
            'quantity' => (float) $this->quantity,
            'workflow_status' => $this->workflow_status?->value ?? $this->workflow_status,
            'billing_status' => $this->billing_status?->value ?? $this->billing_status,
            'performed_by' => $this->performed_by,
            'performed_at' => $this->performed_at,
            'cancelled_at' => $this->cancelled_at,
            'notes' => $this->notes,
            'prestation_unit' => $this->whenLoaded('prestationUnit', fn () => [
                'id' => $this->prestationUnit?->id,
                'prestation' => [
                    'id' => $this->prestationUnit?->prestation?->id,
                    'name' => $this->prestationUnit?->prestation?->name,
                    'type' => $this->prestationUnit?->prestation?->type?->value ?? $this->prestationUnit?->prestation?->type,
                ],
                'unit' => [
                    'id' => $this->prestationUnit?->unit?->id,
                    'name' => $this->prestationUnit?->unit?->name,
                ],
            ]),
        ];
    }
}
