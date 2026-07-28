<?php

namespace App\Services\Admin;

use App\Models\Prestation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PrestationService
{
    public function getAll()
    {
        return Prestation::query()
            ->with(['units'])
            ->latest()
            ->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = Prestation::query()
            ->latest()
            ->with(['units']);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => Prestation::count(),
            'active' => Prestation::where('is_active', true)->count(),
            'inactive' => Prestation::where('is_active', false)->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function getActivePrestations(): Collection
    {
        return Prestation::where('is_active', true)
            ->with(['units'])
            ->get();
    }

    public function find(int $id): Prestation
    {
        return Prestation::with(['units'])
            ->findOrFail($id);
    }

    public function create(array $data): Prestation
    {
        return DB::transaction(function () use ($data) {
            $unitIds = $data['unit_ids'] ?? [];
            unset($data['unit_ids']);

            $prestation = Prestation::create($data);

            if (!empty($unitIds)) {
                $prestation->units()->sync($unitIds);
            }

            return $prestation->fresh(['units']);
        });
    }

    public function update(array $data, Prestation $prestation): Prestation
    {
        return DB::transaction(function () use ($data, $prestation) {
            $unitIds = $data['unit_ids'] ?? [];
            unset($data['unit_ids']);

            $prestation->update($data);

            if (!empty($unitIds)) {
                $prestation->units()->sync($unitIds);
            } else {
                $prestation->units()->detach();
            }

            return $prestation->fresh(['units']);
        });
    }

    public function toggleStatus(Prestation $prestation, bool $isActive): Prestation
    {
        $prestation->update(['is_active' => $isActive]);

        return $prestation->fresh(['units']);
    }

    public function delete(Prestation $prestation): bool
    {
        return (bool) $prestation->delete();
    }
}
