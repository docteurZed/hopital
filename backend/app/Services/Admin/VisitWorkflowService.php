<?php

namespace App\Services\Admin;

use App\Enums\VisitStatusEnum;
use App\Models\User;
use App\Models\Visit;

class VisitWorkflowService
{
    public function paginate(array $filters, User $user): array
    {
        $query = Visit::query()
            ->with(['patient', 'creator', 'orders.items.prestationUnit.prestation', 'orders.items.prestationUnit.unit'])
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
        return $this->update($visit, [
            'status' => VisitStatusEnum::COMPLETED->value,
            'closed_at' => now(),
        ]);
    }

    public function find(int $id): Visit
    {
        return Visit::query()
            ->with(['patient', 'creator', 'orders.items.prestationUnit.prestation', 'orders.items.prestationUnit.unit'])
            ->findOrFail($id);
    }
}
