<?php

namespace App\Services\Admin;

use App\Models\PrestationUnit;
use App\Models\PrestationUnitPrice;
use Illuminate\Support\Facades\DB;

class PrestationUnitService
{
    public function __construct(protected PrestationService $prestationService) {}

    public function paginate(array $filters = []): array
    {
        $query = PrestationUnit::query()
            ->withCount('prices')
            ->with(['unit', 'prestation', 'prices.insurance'])
            ->orderByRaw(
                '(select count(*) from prestation_unit_prices
              where prestation_unit_prices.prestation_unit_id = prestation_units.id) = 0 desc'
            );

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('validity', 'like', "%{$search}%")
                    ->orWhereHas('unit', fn($uq) => $uq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('prestation', fn($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', (int) $filters['unit_id']);
        }

        if (!empty($filters['module_type'])) {
            $query->whereHas('prestation', fn ($prestation) => $prestation->where('module_type', $filters['module_type']));
        }

        // N'expose que les prestations facturables (au moins un tarif configuré), ex: pour
        // la création de commandes qui seront facturées.
        if (!empty($filters['priced_only'])) {
            $query->has('prices');
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        return [
            'paginator' => $paginator,
            'stats' => [
                'total' => PrestationUnit::count(),
                'without_price' => PrestationUnit::doesntHave('prices')->count(),
            ],
        ];
    }

    public function find(int $id): PrestationUnit
    {
        return PrestationUnit::with(['unit', 'prestation', 'prices.insurance'])->findOrFail($id);
    }

    public function updateValidity(PrestationUnit $prestationUnit, array $data): PrestationUnit
    {
        $prestationUnit->update(['validity' => $data['validity'] ?? null]);

        return $prestationUnit->fresh(['unit', 'prestation', 'prices.insurance']);
    }

    public function addPrice(PrestationUnit $prestationUnit, array $data): PrestationUnitPrice
    {
        return DB::transaction(function () use ($prestationUnit, $data) {
            $price = $prestationUnit->prices()->create($data)->load('insurance');

            if ($prestationUnit->prestation) {
                $this->prestationService->syncActivationStatus($prestationUnit->prestation);
            }

            return $price;
        });
    }

    public function updatePrice(PrestationUnitPrice $price, array $data): PrestationUnitPrice
    {
        $price->update($data);

        return $price->fresh('insurance');
    }

    public function deletePrice(PrestationUnitPrice $price): bool
    {
        return DB::transaction(function () use ($price) {
            $prestationUnit = $price->prestationUnit()->with('prestation')->first();
            $deleted = (bool) $price->delete();

            if ($deleted && $prestationUnit?->prestation) {
                $this->prestationService->syncActivationStatus($prestationUnit->prestation);
            }

            return $deleted;
        });
    }
}
