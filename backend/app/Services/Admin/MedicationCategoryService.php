<?php

namespace App\Services\Admin;

use App\Models\MedicationCategory;

class MedicationCategoryService
{
    public function getAll()
    {
        return MedicationCategory::query()
            ->with([
                'parent',
                'children',
                'dcis',
            ])
            ->orderBy('name', 'asc')
            ->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = MedicationCategory::query()
            ->with([
                'parent',
                'children',
                'dcis',
            ])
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
            'total' => MedicationCategory::count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function find(int $id): MedicationCategory
    {
        return MedicationCategory::findOrFail($id)
            ->load([
                'parent',
                'children',
                'dcis',
            ]);
    }

    public function create(array $data): MedicationCategory
    {
        $medicationCategory = MedicationCategory::create($data);

        return $medicationCategory->load([
            'parent',
            'children',
            'dcis',
        ]);
    }

    public function update(array $data, MedicationCategory $medicationCategory): MedicationCategory
    {
        $medicationCategory->update($data);

        return $medicationCategory->fresh([
            'parent',
            'children',
            'dcis',
        ]);
    }

    public function delete(MedicationCategory $medicationCategory): bool
    {
        return (bool) $medicationCategory->delete();
    }
}
