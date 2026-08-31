<?php

namespace App\Services\Admin;

use App\Models\MedicationDci;

class MedicationDciService
{
    public function getAll()
    {
        return MedicationDci::query()
            ->with([
                'category',
            ])
            ->orderBy('name', 'asc')
            ->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = MedicationDci::query()
            ->with([
                'category',
            ])
            ->orderBy('name', 'asc');

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('category.parent', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => MedicationDci::count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function find(int $id): MedicationDci
    {
        return MedicationDci::findOrFail($id)
            ->load([
                'category',
            ]);
    }

    public function create(array $data): MedicationDci
    {
        $medicationDci = MedicationDci::create($data);

        return $medicationDci->load([
            'category'
        ]);
    }

    public function update(array $data, MedicationDci $medicationDci): MedicationDci
    {
        $medicationDci->update($data);

        return $medicationDci->fresh([
            'category'
        ]);
    }

    public function delete(MedicationDci $medicationDci): bool
    {
        return (bool) $medicationDci->delete();
    }
}
