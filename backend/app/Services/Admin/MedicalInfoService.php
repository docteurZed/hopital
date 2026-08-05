<?php

namespace App\Services\Admin;

use App\Models\MedicalInfo;
use Illuminate\Support\Collection;

class MedicalInfoService
{
    public function getAll()
    {
        return MedicalInfo::query()->latest()->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = MedicalInfo::query()
            ->latest();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('label', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => MedicalInfo::count(),
            'active' => MedicalInfo::where('is_active', true)->count(),
            'inactive' => MedicalInfo::where('is_active', false)->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function getActiveMedicalInfos(): Collection
    {
        return MedicalInfo::where('is_active', true)->get();
    }

    public function find(int $id): MedicalInfo
    {
        return MedicalInfo::findOrFail($id);
    }

    public function create(array $data): MedicalInfo
    {
        return MedicalInfo::create($data);
    }

    public function update(array $data, MedicalInfo $medicalInfo): MedicalInfo
    {
        $medicalInfo->update($data);

        return $medicalInfo->fresh();
    }

    public function toggleStatus(MedicalInfo $medicalInfo, bool $isActive): MedicalInfo
    {
        $medicalInfo->update(['is_active' => $isActive]);

        return $medicalInfo->fresh();
    }

    public function delete(MedicalInfo $medicalInfo): bool
    {
        return (bool) $medicalInfo->delete();
    }
}
