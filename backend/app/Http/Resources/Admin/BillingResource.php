<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'visit_id' => $this->visit_id,
            'reference' => $this->reference,
            'status' => $this->status?->value ?? $this->status,
            'issued_at' => $this->issued_at,
            'cancelled_at' => $this->cancelled_at,
            'cancelled_by' => $this->cancelled_by,
            'cancellation_reason' => $this->cancellation_reason,
            'total_amount' => (float) $this->total_amount,
            'patient_amount' => (float) $this->patient_amount,
            'insurance_amount' => (float) $this->insurance_amount,
            'paid_amount' => (float) $this->paid_amount,
            'balance_due' => (float) $this->balance_due,
            'patient_balance_due' => (float) ($this->patient_balance_due ?? max((float) ($this->patient_amount ?? 0), 0)),
            'insurance_balance_due' => (float) ($this->insurance_balance_due ?? max((float) ($this->insurance_amount ?? 0), 0)),
            'created_by' => $this->created_by,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'visit' => new VisitResource($this->whenLoaded('visit')),
            'creator' => new UserResource($this->whenLoaded('creator')),
            'items' => BillingItemResource::collection($this->whenLoaded('items')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
