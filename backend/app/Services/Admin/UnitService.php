<?php

namespace App\Services\Admin;

use App\Models\Unit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UnitService
{
    public function getAll()
    {
        return Unit::query()
            ->with(['users', 'prestations'])
            ->latest()
            ->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = Unit::query()
            ->latest()
            ->with(['users', 'prestations']);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('matricule', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => Unit::count(),
            'active' => Unit::where('is_active', true)->count(),
            'inactive' => Unit::where('is_active', false)->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function getActiveUnits(): Collection
    {
        return Unit::where('is_active', true)
            ->with(['users', 'prestations'])
            ->get();
    }

    public function find(int $id): Unit
    {
        return Unit::with(['users', 'prestations'])
            ->findOrFail($id);
    }

    public function create(array $data): Unit
    {
        return DB::transaction(function () use ($data) {
            $prestationIds = $data['prestation_ids'] ?? [];
            unset($data['prestation_ids']);

            $unit = Unit::create($data);

            if (!empty($prestationIds)) {
                $unit->prestations()->sync($prestationIds);
            }

            return $unit->fresh(['users', 'prestations']);
        });
    }

    public function update(array $data, Unit $unit): Unit
    {
        return DB::transaction(function () use ($data, $unit) {
            $prestationIds = $data['prestation_ids'] ?? [];
            unset($data['prestation_ids']);

            $unit->update($data);

            if (!empty($prestationIds)) {
                $unit->prestations()->sync($prestationIds);
            } else {
                $unit->prestations()->detach();
            }

            return $unit->fresh(['users', 'prestations']);
        });
    }

    public function toggleStatus(Unit $unit, bool $isActive): Unit
    {
        $unit->update(['is_active' => $isActive]);

        return $unit->fresh();
    }

    public function delete(Unit $unit): bool
    {
        return (bool) $unit->delete();
    }
}
