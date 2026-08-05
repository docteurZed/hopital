<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentAllocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'billing_item_id' => $this->billing_item_id,
            'allocated_amount' => (float) $this->allocated_amount,
            'billing_item' => new BillingItemResource($this->whenLoaded('billingItem')),
        ];
    }
}
