<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'visit_id' => $this->visit_id,
            'billing_id' => $this->billing_id,
            'reference' => $this->reference,
            'amount' => (float) $this->amount,
            'payer_type' => $this->payer_type?->value ?? $this->payer_type,
            'insurance_id' => $this->insurance_id,
            'payment_method' => $this->payment_method,
            'paid_at' => $this->paid_at,
            'recorded_by' => $this->recorded_by,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'allocations' => PaymentAllocationResource::collection($this->whenLoaded('allocations')),
            'insurance' => new InsuranceResource($this->whenLoaded('insurance')),
            'recorder' => new UserResource($this->whenLoaded('recorder')),
            'visit' => $this->whenLoaded('visit', fn () => [
                'id' => $this->visit?->id,
                'patient' => $this->visit?->relationLoaded('patient') ? [
                    'id' => $this->visit->patient?->id,
                    'full_name' => $this->visit->patient?->full_name,
                ] : null,
            ]),
            'billing' => $this->whenLoaded('billing', fn () => $this->billing ? [
                'id' => $this->billing->id,
                'reference' => $this->billing->reference,
            ] : null),
        ];
    }
}
