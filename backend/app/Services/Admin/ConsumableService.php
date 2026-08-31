<?php

namespace App\Services\Admin;

use App\Models\Consumable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ConsumableService
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = Consumable::query()->withSum('stocks as total_quantity_on_hand', 'quantity_on_hand')->latest();

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function create(array $data): Consumable
    {
        return Consumable::query()->create([
            'code' => $data['code'] ?? null,
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'unit' => $data['unit'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function update(Consumable $consumable, array $data): Consumable
    {
        $consumable->update([
            'name' => $data['name'] ?? $consumable->name,
            'category' => $data['category'] ?? $consumable->category,
            'unit' => $data['unit'] ?? $consumable->unit,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $consumable->is_active,
        ]);

        return $consumable->fresh();
    }

    public function delete(Consumable $consumable): void
    {
        $consumable->delete();
    }

    public function toggleStatus(Consumable $consumable): Consumable
    {
        $consumable->update(['is_active' => !$consumable->is_active]);

        return $consumable->fresh();
    }
}
