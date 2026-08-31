<?php

namespace App\Services\Admin;

use App\Models\MedicationRoute;

class MedicationRouteService
{
    public function getAll()
    {
        return MedicationRoute::query()
            ->orderBy('name', 'asc')
            ->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = MedicationRoute::query()
            ->orderBy('name', 'asc');

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => MedicationRoute::count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function find(int $id): MedicationRoute
    {
        return MedicationRoute::findOrFail($id);
    }

    public function create(array $data): MedicationRoute
    {
        $medicationRoute = MedicationRoute::create($data);

        return $medicationRoute;
    }

    public function update(array $data, MedicationRoute $medicationRoute): MedicationRoute
    {
        $medicationRoute->update($data);

        return $medicationRoute->fresh();
    }

    public function delete(MedicationRoute $medicationRoute): bool
    {
        return (bool) $medicationRoute->delete();
    }
}
