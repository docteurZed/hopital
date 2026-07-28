<?php

namespace App\Services\Admin;

use App\Models\Insurance;
use Illuminate\Support\Collection;

class InsuranceService
{
    public function getAll()
    {
        return Insurance::query()->latest()->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = Insurance::query()
            ->latest();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => Insurance::count(),
            'active' => Insurance::where('is_active', true)->count(),
            'inactive' => Insurance::where('is_active', false)->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function getActiveInsurances(): Collection
    {
        return Insurance::where('is_active', true)->get();
    }

    public function find(int $id): Insurance
    {
        return Insurance::findOrFail($id);
    }

    public function create(array $data): Insurance
    {
        return Insurance::create($data);
    }

    public function update(array $data, Insurance $insurance): Insurance
    {
        $insurance->update($data);

        return $insurance->fresh();
    }

    public function toggleStatus(Insurance $insurance, bool $isActive): Insurance
    {
        $insurance->update(['is_active' => $isActive]);

        return $insurance->fresh();
    }

    public function delete(Insurance $insurance): bool
    {
        return (bool) $insurance->delete();
    }
}
