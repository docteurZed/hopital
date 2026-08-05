<?php

namespace App\Services\Admin;

use App\Models\Patient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PatientService
{
    public function getAll()
    {
        return Patient::query()
            ->with(['insurances'])
            ->latest()
            ->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = Patient::query()
            ->latest()
            ->with(['insurances']);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => Patient::count(),
            'has_insurance' => Patient::whereHas('insurances')->count(),
            'no_insurance' => Patient::whereDoesntHave('insurances')->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function find(int $id): Patient
    {
        return Patient::with(['insurances'])
            ->findOrFail($id);
    }

    public function search(string $term): Collection
    {
        $search = trim($term);

        if ($search === '') {
            return collect();
        }

        return Patient::query()
            ->where(function ($query) use ($search) {
                $query->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            })
            ->latest()
            ->limit(20)
            ->get();
    }

    public function create(array $data): Patient
    {
        return DB::transaction(function () use ($data) {
            $insurances = $this->formatInsuranceSyncPayload($data['insurances'] ?? []);
            unset($data['insurances']);

            $patient = Patient::create($data);

            $patient->insurances()->sync($insurances);

            return $patient->fresh(['insurances']);
        });
    }

    public function update(array $data, Patient $patient): Patient
    {
        return DB::transaction(function () use ($data, $patient) {
            $insurances = $this->formatInsuranceSyncPayload($data['insurances'] ?? []);
            unset($data['insurances']);

            $patient->update($data);

            if (!empty($insurances)) {
                $patient->insurances()->sync($insurances);
            } else {
                $patient->insurances()->detach();
            }

            return $patient->fresh(['insurances']);
        });
    }

    public function delete(Patient $patient): bool
    {
        return (bool) $patient->delete();
    }

    private function formatInsuranceSyncPayload(array $insurances): array
    {
        return collect($insurances)
            ->filter(fn (mixed $insurance): bool => is_array($insurance) && !empty($insurance['id']))
            ->mapWithKeys(function (array $insurance): array {
                return [
                    (int) $insurance['id'] => [
                        'reference' => $insurance['reference'] ?? null,
                        'is_primary' => (bool) ($insurance['is_primary'] ?? false),
                        'is_active' => (bool) ($insurance['is_active'] ?? true),
                        'valid_from' => $insurance['valid_from'] ?? null,
                        'valid_until' => $insurance['valid_until'] ?? null,
                    ],
                ];
            })
            ->all();
    }
}
