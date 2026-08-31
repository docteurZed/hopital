<?php

namespace App\Services\Admin;

use App\Enums\OrderItemWorkflowStatusEnum;
use App\Enums\OrderPriorityEnum;
use App\Enums\OrderStatusEnum;
use App\Events\OrderItemReadyForExecution;
use App\Enums\VisitStatusEnum;
use App\Models\Order;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VisitService
{
    public function create(array $data, User $user): Visit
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
                    'unit_id' => $orderData['destination_unit_id'] ?? $orderData['unit_id'] ?? null,
                    'priority' => $orderData['priority'] ?? OrderPriorityEnum::ROUTINE->value,
                    'status' => OrderStatusEnum::REQUESTED->value,
                    'notes' => $orderData['notes'] ?? null,
                ]);

                foreach (($orderData['items'] ?? []) as $itemData) {
                    $item = $order->items()->create([
                        'prestation_unit_id' => (int) $itemData['prestation_unit_id'],
                        'workflow_status' => OrderItemWorkflowStatusEnum::READY->value,
                        'notes' => $itemData['notes'] ?? null,
                    ]);
                    OrderItemReadyForExecution::dispatch($item);
                }
            }

            return $visit->fresh(['patient', 'creator', 'orders.items.prestationUnit.prestation', 'orders.items.prestationUnit.unit', 'orders.items.prescriptionItem.medication.brand', 'orders.items.prescriptionItem.medication.dci']);
        });
    }

    public function patientContext(int $patientId): array
    {
        $patient = Patient::query()
            ->with(['insurances'])
            ->findOrFail($patientId);

        $latestVisit = Visit::query()
            ->where('patient_id', $patient->id)
            ->latest()
            ->first();

        $activeVisit = null;

        if ($latestVisit && in_array(
            $latestVisit->status,
            [
                VisitStatusEnum::WAITING,
                VisitStatusEnum::IN_PROGRESS,
            ],
            true
        )) {
            $activeVisit = $latestVisit->load([
                'patient',
                'creator',
                'orders.items.prestationUnit.prestation',
                'orders.items.prestationUnit.unit',
                'orders.items.prescriptionItem.medication.brand',
                'orders.items.prescriptionItem.medication.dci',
            ]);
        }

        return [
            'patient' => $patient,
            'active_visit' => $activeVisit,
        ];
    }

    public function paginate(array $filters, User $user): array
    {
        $query = Visit::query()
            ->with(['patient', 'creator', 'orders.items.prestationUnit.prestation', 'orders.items.prestationUnit.unit', 'orders.items.prescriptionItem.medication.brand', 'orders.items.prescriptionItem.medication.dci'])
            ->latest();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', (int) $filters['patient_id']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('reference', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['date']) && $filters['date'] === 'today') {
            $query->whereDate('created_at', now()->toDateString());
        }

        if (!empty($filters['unit_id'])) {
            $query->whereHas('orders', fn ($orderQuery) => $orderQuery->where('destination_unit_id', (int) $filters['unit_id']));
        }

        if (!empty($filters['order_type'])) {
            $query->whereHas('orders', fn ($orderQuery) => $orderQuery->where('type', $filters['order_type']));
        }

        if (!$user->can('voir les passages')) {
            $query->where('created_by', $user->id);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => Visit::count(),
            'today_visits' => Visit::whereDate('created_at', now()->toDateString())->count(),
            'today_waiting_visits' => Visit::whereDate('created_at', now()->toDateString())->where('status', VisitStatusEnum::WAITING->value)->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function update(Visit $visit, array $data): Visit
    {
        $visit->update([
            'status' => $data['status'] ?? $visit->status,
            'arrival_at' => $data['arrival_at'] ?? $visit->arrival_at,
            'closed_at' => $data['closed_at'] ?? $visit->closed_at,
            'notes' => $data['notes'] ?? $visit->notes,
        ]);

        return $visit->fresh(['patient', 'creator', 'orders.items.prestationUnit.prestation', 'orders.items.prestationUnit.unit']);
    }

    public function close(Visit $visit): Visit
    {
        $hasUnpaidBills = $visit->billings()
            ->whereIn('status', ['issued', 'partially_paid'])
            ->where('balance_due', '>', 0)
            ->exists();

        if ($hasUnpaidBills) {
            throw ValidationException::withMessages([
                'visit' => ['Cette visite comporte des factures non soldées. Le patient doit régler son solde avant de clôturer la visite.'],
            ]);
        }

        return $this->update($visit, [
            'status' => VisitStatusEnum::COMPLETED->value,
            'closed_at' => now(),
        ]);
    }

    public function find(int $id): Visit
    {
        return Visit::query()
            ->with([
                'patient.insurances',
                'creator',
                'orders.items.prestationUnit.prestation',
                'orders.items.prestationUnit.unit',
                'orders.items.prestationUnit.prices',
            ])
            ->findOrFail($id);
    }
}
