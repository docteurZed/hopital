<?php

namespace App\Services\Admin;
use App\Models\Patient;
use App\Enums\OrderItemWorkflowStatusEnum;
use App\Enums\OrderPriorityEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\VisitStatusEnum;
use App\Models\Order;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AdmissionService
{
    public function openVisit(array $data, User $user): Visit
    {
        return DB::transaction(function () use ($data, $user) {
            $initialOrders = Arr::pull($data, 'initial_orders', []);

            $visit = Visit::query()->create([
                'patient_id' => (int) $data['patient_id'],
                'status' => VisitStatusEnum::WAITING->value,
                'arrival_at' => $data['arrival_at'] ?? now(),
                'created_by' => $user->id,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($initialOrders as $orderData) {
                $order = Order::query()->create([
                    'visit_id' => $visit->id,
                    'source_unit_id' => null,
                    'destination_unit_id' => $orderData['destination_unit_id'] ?? null,
                    'requested_by' => $user->id,
                    'type' => $orderData['type'],
                    'priority' => $orderData['priority'] ?? OrderPriorityEnum::ROUTINE->value,
                    'status' => OrderStatusEnum::REQUESTED->value,
                    'notes' => $orderData['notes'] ?? null,
                ]);

                foreach (($orderData['items'] ?? []) as $itemData) {
                    $order->items()->create([
                        'prestation_unit_id' => (int) $itemData['prestation_unit_id'],
                        'quantity' => (float) ($itemData['quantity'] ?? 1),
                        'workflow_status' => OrderItemWorkflowStatusEnum::CREATED->value,
                        'notes' => $itemData['notes'] ?? null,
                    ]);
                }
            }

            return $visit->fresh(['patient', 'creator', 'orders.items.prestationUnit.prestation', 'orders.items.prestationUnit.unit']);
        });
    }

public function context(int $patientId): array
{
    $patient = Patient::query()->with(['insurances'])->findOrFail($patientId);

    $latestVisit = Visit::query()
        ->where('patient_id', $patient->id)
        ->latest()
        ->first();

    $activeVisit = null;

    if ($latestVisit && in_array($latestVisit->status, [
        VisitStatusEnum::WAITING->value,
        VisitStatusEnum::IN_PROGRESS->value,
    ], true)) {
        $activeVisit = $latestVisit->load([
            'patient', 'creator',
            'orders.items.prestationUnit.prestation',
            'orders.items.prestationUnit.unit',
        ]);
    }

    return ['patient' => $patient, 'active_visit' => $activeVisit];
}
}
