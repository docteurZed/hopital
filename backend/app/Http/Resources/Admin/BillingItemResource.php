<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillingItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $allocated = (float) ($this->whenLoaded('paymentAllocations', fn () => $this->paymentAllocations->sum('allocated_amount')) ?? 0);

        return [
            'id' => $this->id,
            'billing_id' => $this->billing_id,
            'order_item_id' => $this->order_item_id,
            'prestation_unit_price_id' => $this->prestation_unit_price_id,
            'quantity' => (float) $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'gross_amount' => (float) $this->gross_amount,
            'insurance_id' => $this->insurance_id,
            'insurance_rate' => (float) $this->insurance_rate,
            'insurance_amount' => (float) $this->insurance_amount,
            'patient_amount' => (float) $this->patient_amount,
            'allocated_amount' => $allocated,
            'remaining_amount' => round(max((float) $this->gross_amount - $allocated, 0), 2),
            'status' => $this->status?->value ?? $this->status,
            'order_item' => new OrderItemResource($this->whenLoaded('orderItem')),
            'insurance' => new InsuranceResource($this->whenLoaded('insurance')),
        ];
    }
}
