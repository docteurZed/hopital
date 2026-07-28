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
            ->with(['insurance'])
            ->latest()
            ->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = Patient::query()
            ->latest()
            ->with(['insurance']);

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
            'has_insurance' => Patient::whereNotNull('insurance_id')->count(),
            'no_insurance' => Patient::whereNull('insurance_id')->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function find(int $id): Patient
    {
        return Patient::with(['insurance'])
            ->findOrFail($id);
    }

    public function create(array $data): Patient
    {
        return DB::transaction(function () use ($data) {
            $patient = Patient::create($data);

            return $patient->fresh(['insurance']);
        });
    }

    public function update(array $data, Patient $patient): Patient
    {
        return DB::transaction(function () use ($data, $patient) {
            $patient->update($data);

            return $patient->fresh(['insurance']);
        });
    }

    public function delete(Patient $patient): bool
    {
        return (bool) $patient->delete();
    }
}
