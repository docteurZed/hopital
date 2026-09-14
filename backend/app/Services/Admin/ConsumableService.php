<?php

namespace App\Services\Admin;

use App\Models\Consumable;
use Illuminate\Support\Facades\DB;

class ConsumableService
{
    public function paginate(array $filters = []): array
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

        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => Consumable::count(),
            'active' => Consumable::where('is_active', true)->count(),
            'inactive' => Consumable::where('is_active', false)->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function find(int $id): Consumable
    {
        return Consumable::with('stocks')->findOrFail($id);
    }

    public function create(array $data): Consumable
    {
        return DB::transaction(function () use ($data) {
            $stocks = $data['stocks'] ?? [];
            unset($data['stocks']);

            $consumable = Consumable::query()->create([
                'code' => $data['code'] ?? null,
                'name' => $data['name'],
                'category' => $data['category'] ?? null,
                'unit' => $data['unit'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            foreach ($stocks as $stock) {
                $consumable->stocks()->create([
                    'unit_id' => $stock['unit_id'] ?? null,
                    'batch_number' => $stock['batch_number'] ?? null,
                    'expiry_date' => $stock['expiry_date'] ?? null,
                    'quantity_on_hand' => $stock['quantity_on_hand'] ?? 0,
                    'unit_cost' => $stock['unit_cost'] ?? 0,
                    'unit_price' => $stock['unit_price'] ?? 0,
                    'received_at' => $stock['received_at'] ?? now(),
                    'notes' => $stock['notes'] ?? null,
                ]);
            }

            return $consumable->fresh()->load('stocks');
        });
    }

    public function update(Consumable $consumable, array $data): Consumable
    {
        return DB::transaction(function () use ($consumable, $data) {
            $stocks = $data['stocks'] ?? [];
            unset($data['stocks']);

            $consumable->update([
                'name' => $data['name'] ?? $consumable->name,
                'category' => $data['category'] ?? $consumable->category,
                'unit' => $data['unit'] ?? $consumable->unit,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $consumable->is_active,
            ]);

            // Supprimer les stocks existants et les recréer
            $consumable->stocks()->delete();
            foreach ($stocks as $stock) {
                $consumable->stocks()->create([
                    'unit_id' => $stock['unit_id'] ?? null,
                    'batch_number' => $stock['batch_number'] ?? null,
                    'expiry_date' => $stock['expiry_date'] ?? null,
                    'quantity_on_hand' => $stock['quantity_on_hand'] ?? 0,
                    'unit_cost' => $stock['unit_cost'] ?? 0,
                    'unit_price' => $stock['unit_price'] ?? 0,
                    'received_at' => $stock['received_at'] ?? now(),
                    'notes' => $stock['notes'] ?? null,
                ]);
            }

            return $consumable->fresh()->load('stocks');
        });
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
