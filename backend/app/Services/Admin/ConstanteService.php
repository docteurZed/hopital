<?php

namespace App\Services\Admin;

use App\Models\Constante;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class ConstanteService
{
    public function getAll()
    {
        return Constante::query()
            ->with(['ranges'])
            ->latest()
            ->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = Constante::query()
            ->with(['ranges'])
            ->latest();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('unit', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => Constante::count(),
            'active' => Constante::where('is_active', true)->count(),
            'inactive' => Constante::where('is_active', false)->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function getActiveConstantes(): Collection
    {
        return Constante::where('is_active', true)
            ->with('ranges')
            ->get();
    }

    public function find(int $id): Constante
    {
        return Constante::findOrFail($id)->load('ranges');
    }

    public function create(array $data): Constante
    {
        return DB::transaction(function () use ($data) {
            $ranges = $data['ranges'] ?? [];
            unset($data['ranges']);

            $constante = Constante::create($data);

            $this->syncRanges($constante, $ranges);

            return $constante->fresh(['ranges']);
        });
    }

    public function update(array $data, Constante $constante): Constante
    {
        return DB::transaction(function () use ($data, $constante) {
            $ranges = $data['ranges'] ?? null;
            unset($data['ranges']);

            $constante->update($data);

            // On ne touche aux ranges que si la clé a été envoyée (permet un update partiel sans y toucher)
            if ($ranges !== null) {
                $this->syncRanges($constante, $ranges);
            }

            return $constante->fresh(['ranges']);
        });
    }

    public function delete(Constante $constante): bool
    {
        return (bool) $constante->delete();
    }

    public function toggleStatus(Constante $constante, bool $isActive): Constante
    {
        $constante->update(['is_active' => $isActive]);

        return $constante->fresh(['ranges']);
    }

    protected function syncRanges(Constante $constante, array $ranges): void
    {
        $incomingIds = collect($ranges)->pluck('id')->filter()->all();

        $constante->ranges()
            ->when(!empty($incomingIds), fn($q) => $q->whereNotIn('id', $incomingIds))
            ->delete();

        foreach ($ranges as $range) {
            $referenceType = $range['reference_type'] ?? 'range';

            $attributes = [
                'gender' => $range['gender'] ?? null,
                'period' => $range['period'] ?? 'postnatal',
                'min_age_days' => $range['min_age_days'] ?? 0,
                'max_age_days' => $range['max_age_days'] ?? null,
                'reference_type' => $referenceType,
                'reference_min' => $referenceType === 'range' ? ($range['reference_min'] ?? null) : null,
                'reference_max' => $referenceType === 'range' ? ($range['reference_max'] ?? null) : null,
                'reference_value' => $referenceType === 'value' ? ($range['reference_value'] ?? null) : null,
            ];

            if (!empty($range['id'])) {
                $constante->ranges()->where('id', $range['id'])->update($attributes);
            } else {
                $constante->ranges()->create($attributes);
            }
        }
    }
}
