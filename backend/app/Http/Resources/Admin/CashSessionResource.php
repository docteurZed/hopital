<?php

namespace App\Http\Resources\Admin;

use App\Enums\CashSessionStatusEnum;
use App\Services\Admin\CashSessionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isOpen = ($this->status?->value ?? $this->status) === CashSessionStatusEnum::OPEN->value;

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'unit_id' => $this->unit_id,
            'status' => $this->status?->value ?? $this->status,
            'opening_amount' => (float) $this->opening_amount,
            'expected_amount' => $isOpen ? app(CashSessionService::class)->expectedAmount($this->resource) : (float) $this->expected_amount,
            'declared_amount' => $this->declared_amount !== null ? (float) $this->declared_amount : null,
            'variance_amount' => $this->variance_amount !== null ? (float) $this->variance_amount : null,
            'opened_at' => $this->opened_at,
            'closed_at' => $this->closed_at,
            'remitted_at' => $this->remitted_at,
            'remitted_to' => $this->remitted_to,
            'notes' => $this->notes,
            'closing_notes' => $this->closing_notes,
            'remittance_notes' => $this->remittance_notes,
            'user' => new UserResource($this->whenLoaded('user')),
            'unit' => $this->whenLoaded('unit', fn () => ['id' => $this->unit?->id, 'name' => $this->unit?->name]),
            'remitted_to_user' => new UserResource($this->whenLoaded('remittedToUser')),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'reference' => $payment->reference,
                'amount' => (float) $payment->amount,
                'payer_type' => $payment->payer_type?->value ?? $payment->payer_type,
                'payment_method' => $payment->payment_method,
                'paid_at' => $payment->paid_at,
                'patient_name' => $payment->visit?->patient?->full_name,
                'billing_reference' => $payment->billing?->reference,
                'recorded_by' => $payment->recorder?->full_name,
            ])),
        ];
    }
}
