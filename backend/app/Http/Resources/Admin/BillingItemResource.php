<?php

namespace App\Http\Resources\Admin;

use App\Enums\PaymentPayerTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillingItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $allocated = $this->relationLoaded('paymentAllocations')
            ? (float) $this->paymentAllocations->sum('allocated_amount')
            : 0.0;
        $allocatedPatient = $this->relationLoaded('paymentAllocations')
            ? (float) $this->paymentAllocations
                ->filter(fn ($allocation) => in_array($allocation->payment?->payer_type?->value ?? $allocation->payment?->payer_type, [
                    PaymentPayerTypeEnum::PATIENT->value,
                    PaymentPayerTypeEnum::OTHER->value,
                ], true))
                ->sum('allocated_amount')
            : 0.0;
        $allocatedInsurance = $this->relationLoaded('paymentAllocations')
            ? (float) $this->paymentAllocations
                ->filter(fn ($allocation) => ($allocation->payment?->payer_type?->value ?? $allocation->payment?->payer_type) === PaymentPayerTypeEnum::INSURANCE->value)
                ->sum('allocated_amount')
            : 0.0;

        return [
            'id' => $this->id,
            'billing_id' => $this->billing_id,
            'order_item_id' => $this->order_item_id,
            'prestation_unit_price_id' => $this->prestation_unit_price_id,
            'label' => $this->label,
            'quantity' => (float) $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'gross_amount' => (float) $this->gross_amount,
            'pbr' => $this->whenLoaded('prestationUnitPrice', fn () => $this->prestationUnitPrice?->pbr !== null ? (float) $this->prestationUnitPrice->pbr : null),
            'coverage_type' => $this->whenLoaded('prestationUnitPrice', fn () => $this->prestationUnitPrice?->coverage_type),
            'coverage_value' => $this->whenLoaded('prestationUnitPrice', fn () => $this->prestationUnitPrice?->coverage_value !== null ? (float) $this->prestationUnitPrice->coverage_value : null),
            'insurance_id' => $this->insurance_id,
            'insurance_rate' => (float) ($this->insurance_rate ?? 0),
            'insurance_amount' => (float) ($this->insurance_amount ?? 0),
            'patient_amount' => (float) ($this->patient_amount ?? 0),
            'allocated_amount' => (float) $allocated,
            'remaining_amount' => round(max((float) ($this->gross_amount ?? 0) - $allocated, 0), 2),
            'remaining_patient_amount' => round(max((float) ($this->patient_amount ?? 0) - $allocatedPatient, 0), 2),
            'remaining_insurance_amount' => round(max((float) ($this->insurance_amount ?? 0) - $allocatedInsurance, 0), 2),
            'status' => $this->status?->value ?? $this->status,
            'order_item' => new OrderItemResource($this->whenLoaded('orderItem')),
            'insurance' => new InsuranceResource($this->whenLoaded('insurance')),
        ];
    }
}
