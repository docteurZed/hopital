<?php

namespace App\Services\Admin;

use App\Enums\VisitStatusEnum;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Validation\ValidationException;

class VisitService
{
    public function create(array $data, User $user): Visit
    {
        return app(AdmissionService::class)->openVisit($data, $user);
    }

    public function patientContext(int $patientId): array
    {
        return app(AdmissionService::class)->context($patientId);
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
            $query->whereHas('orders', fn ($orderQuery) => $orderQuery->where('unit_id', (int) $filters['unit_id']));
        }

        if (!$user->hasAnyRole(['super_administrateur', 'administrateur'])) {
            $unitIds = $user->units()->pluck('units.id');
            $query->whereHas('orders', fn ($orderQuery) => $orderQuery->whereIn('unit_id', $unitIds));
        }

        $perPage = (int) ($filters['per_page'] ?? 15);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => (clone $query)->count(),
            'today_visits' => (clone $query)->whereDate('created_at', now()->toDateString())->count(),
            'today_waiting_visits' => (clone $query)->whereDate('created_at', now()->toDateString())->where('status', VisitStatusEnum::WAITING->value)->count(),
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
            'clinical_closed_at' => $data['clinical_closed_at'] ?? $visit->clinical_closed_at,
            'administrative_closed_at' => $data['administrative_closed_at'] ?? $visit->administrative_closed_at,
            'financial_closed_at' => $data['financial_closed_at'] ?? $visit->financial_closed_at,
            'notes' => $data['notes'] ?? $visit->notes,
        ]);

        $encounterStatus = match ($data['status'] ?? null) {
            VisitStatusEnum::COMPLETED->value => 'completed',
            VisitStatusEnum::CANCELLED->value => 'cancelled',
            default => null,
        };

        if ($encounterStatus !== null && $visit->encounter_id !== null) {
            $visit->encounter()->update([
                'status' => $encounterStatus,
                'ended_at' => $data['closed_at'] ?? now(),
            ]);
        }

        return $visit->fresh(['patient', 'creator', 'encounter.episode', 'orders.items.prestationUnit.prestation', 'orders.items.prestationUnit.unit']);
    }

    public function close(Visit $visit): Visit
    {
        $this->closeClinical($visit);

        return $this->closeAdministrative($visit);
    }

    public function closeClinical(Visit $visit): Visit
    {
        if ($visit->clinical_closed_at !== null) {
            return $visit->fresh();
        }

        $hasActiveItems = $visit->orders()->whereHas('items', fn ($query) => $query->whereNotIn('workflow_status', ['completed', 'cancelled']))->exists();
        if ($hasActiveItems) {
            throw ValidationException::withMessages([
                'visit' => ['Les actes cliniques doivent être terminés ou annulés avant la clôture clinique.'],
            ]);
        }

        $visit->update(['clinical_closed_at' => now()]);
        if ($visit->encounter_id !== null) {
            $visit->encounter()->update(['status' => 'completed', 'ended_at' => now()]);
        }

        return $visit->fresh();
    }

    public function closeAdministrative(Visit $visit): Visit
    {
        if ($visit->clinical_closed_at === null) {
            throw ValidationException::withMessages([
                'visit' => ['La clôture clinique doit être réalisée avant la clôture administrative.'],
            ]);
        }

        return $this->update($visit, [
            'status' => VisitStatusEnum::COMPLETED->value,
            'closed_at' => now(),
            'administrative_closed_at' => now(),
        ]);
    }

    public function closeFinancial(Visit $visit): Visit
    {
        if ($visit->administrative_closed_at === null) {
            throw ValidationException::withMessages([
                'visit' => ['La clôture administrative doit être réalisée avant la clôture financière.'],
            ]);
        }

        $hasUnpaidBills = $visit->billings()
            ->whereIn('status', ['issued', 'partially_paid'])
            ->where('balance_due', '>', 0)
            ->exists();

        if ($hasUnpaidBills) {
            throw ValidationException::withMessages([
                'visit' => ['Cette visite comporte des créances non soldées.'],
            ]);
        }

        $visit->update(['financial_closed_at' => now()]);

        return $visit->fresh();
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
