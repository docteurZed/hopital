<?php

namespace App\Services\Admin;

use App\Models\Holiday;
use Illuminate\Support\Collection;

class HolidayService
{
    public function getAll()
    {
        return Holiday::query()->latest()->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = Holiday::query()
            ->latest();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('date', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => Holiday::count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function find(int $id): Holiday
    {
        return Holiday::findOrFail($id);
    }

    public function create(array $data): Holiday
    {
        return Holiday::create($data);
    }

    public function update(array $data, Holiday $holiday): Holiday
    {
        $holiday->update($data);

        return $holiday->fresh();
    }

    public function delete(Holiday $holiday): bool
    {
        return (bool) $holiday->delete();
    }
}
