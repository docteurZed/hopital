<?php

namespace App\Services\Admin;

use App\Models\MedicationForm;

class MedicationFormService
{
    public function getAll()
    {
        return MedicationForm::query()
            ->orderBy('name', 'asc')
            ->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = MedicationForm::query()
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
            'total' => MedicationForm::count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function find(int $id): MedicationForm
    {
        return MedicationForm::findOrFail($id);
    }

    public function create(array $data): MedicationForm
    {
        $medicationForm = MedicationForm::create($data);

        return $medicationForm;
    }

    public function update(array $data, MedicationForm $medicationForm): MedicationForm
    {
        $medicationForm->update($data);

        return $medicationForm->fresh();
    }

    public function delete(MedicationForm $medicationForm): bool
    {
        return (bool) $medicationForm->delete();
    }
}
