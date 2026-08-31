<?php

namespace App\Services\Admin;

use App\Enums\CashSessionStatusEnum;
use App\Enums\PaymentPayerTypeEnum;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\CashSession;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function recordPayment(BillingService $billingService, Billing $billing, User $user, array $data): array
    {
        return DB::transaction(function () use ($billingService, $billing, $user, $data) {
            $billing = $billingService->find($billing->id);

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Le montant du paiement doit être positif.'],
                ]);
            }

            $payerType = PaymentPayerTypeEnum::PATIENT->value;
            $insuranceId = null;
            $paymentMethod = $data['payment_method'] ?? null;

            $cashSession = CashSession::query()
                ->where('user_id', $user->id)
                ->where('status', CashSessionStatusEnum::OPEN->value)
                ->first();

            if (!$cashSession) {
                throw ValidationException::withMessages([
                    'cash_session' => ['Ouvrez votre caisse avant d\'enregistrer un paiement.'],
                ]);
            }

            $payment = Payment::query()->create([
                'visit_id' => $billing->visit_id,
                'billing_id' => $billing->id,
                'cash_session_id' => $cashSession->id,
                'amount' => $amount,
                'payer_type' => $payerType,
                'insurance_id' => $insuranceId,
                'payment_method' => $paymentMethod,
                'paid_at' => $data['paid_at'] ?? now(),
                'recorded_by' => $user->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $remaining = $amount;
            $allocatedToPatientShare = 0.0;
            $allocatedToInsuranceShare = 0.0;

            if ($remaining > 0) {
                $orderedItems = $billing->items->sortBy('id')->values();
                foreach ($orderedItems as $billingItem) {
                    $available = min($remaining, $billingService->remainingForPayer($billingItem, $payerType, $insuranceId));
                    if ($available <= 0) {
                        continue;
                    }

                    $payment->allocations()->create([
                        'billing_item_id' => $billingItem->id,
                        'allocated_amount' => $available,
                    ]);

                    if ($payerType === PaymentPayerTypeEnum::PATIENT->value) {
                        $allocatedToPatientShare += min($available, (float) $billingItem->patient_amount);
                        $allocatedToInsuranceShare += max(0, $available - (float) $billingItem->patient_amount);
                    } elseif ($payerType === PaymentPayerTypeEnum::INSURANCE->value) {
                        $allocatedToInsuranceShare += min($available, (float) $billingItem->insurance_amount);
                    }

                    $remaining = round($remaining - $available, 2);
                    if ($remaining <= 0) {
                        break;
                    }
                }
            }

            if ($remaining >= $amount) {
                throw ValidationException::withMessages([
                    'amount' => ['Ce montant ne peut pas être affecté à aucun élément de la facture.'],
                ]);
            }

            $billing->refresh()->loadMissing('items.orderItem');
            $billingService->refreshBillingAmounts($billing);
            $billingService->refreshBillingItemStatuses($billing);

            return [
                'payment' => $payment->fresh(['allocations.billingItem', 'insurance', 'recorder']),
                'billing' => $billingService->find($billing->id),
                'allocated_amount' => round($amount - $remaining, 2),
                'advance_amount' => max($remaining, 0),
                'allocated_to_patient_share' => round($allocatedToPatientShare, 2),
                'allocated_to_insurance_share' => round($allocatedToInsuranceShare, 2),
            ];
        });
    }
}
