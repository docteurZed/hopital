<?php

namespace App\Services\Admin;

use App\Models\Medication;
use App\Models\MedicationBrand;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MedicationService
{
    public function getAll()
    {
        return Medication::query()->latest()->get();
    }

    public function paginate(array $filters = []): array
    {
        $query = Medication::query()
            ->with(['brand', 'dci', 'form', 'route', 'packagings.prices.insurance'])
            ->latest();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->whereHas('brand', fn ($brand) => $brand->where('name', 'like', "%{$search}%"))
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('dose', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));

        $stats = [
            'total' => Medication::count(),
            'active' => Medication::where('is_active', true)->count(),
            'inactive' => Medication::where('is_active', false)->count(),
        ];

        return [
            'paginator' => $paginator,
            'stats' => $stats,
        ];
    }

    public function getActiveMedications(): Collection
    {
        return Medication::query()
            ->where('is_active', true)
            ->with(['brand', 'dci', 'form', 'route', 'packagings.prices'])
            ->orderBy('code')
            ->get();
    }

    public function paginateActive(array $filters = [])
    {
        $query = Medication::query()
            ->where('is_active', true)
            ->with(['brand', 'dci', 'form', 'route', 'packagings.prices'])
            ->orderBy('code');

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($query) use ($search) {
                $query->where('code', 'like', "%{$search}%")
                    ->orWhere('dose', 'like', "%{$search}%")
                    ->orWhereHas('brand', fn ($brand) => $brand->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('dci', fn ($dci) => $dci->where('name', 'like', "%{$search}%"));
            });
        }

        return $query->paginate(
            (int) ($filters['per_page'] ?? 20),
            ['*'],
            'page',
            (int) ($filters['page'] ?? 1),
        );
    }

    public function find(int $id): Medication
    {
        return Medication::with([
            'brand',
            'dci',
            'form',
            'route',
            'packagings.prices.insurance',
        ])->findOrFail($id);
    }

    public function create(array $data): Medication
    {
        return DB::transaction(function () use ($data) {
            $brandName = $data['brand'];
            $packagings = $data['packagings'] ?? [];
            unset($data['brand'], $data['packagings']);

            $brand = MedicationBrand::firstOrCreate(['name' => $brandName]);

            $medication = $brand->medications()->create($data);

            foreach ($packagings as $packagingData) {
                $prices = $packagingData['prices'] ?? [];
                unset($packagingData['prices']);

                $packaging = $medication->packagings()->create($packagingData);

                foreach ($prices as $priceData) {
                    $packaging->prices()->create([
                        ...$priceData,
                        'medication_id' => $medication->id,
                    ]);
                }
            }

            return $medication->fresh(['brand', 'dci', 'form', 'route', 'packagings.prices.insurance']);
        });
    }

    public function update(array $data, Medication $medication): Medication
    {
        return DB::transaction(function () use ($data, $medication) {
            $hasPackagings = array_key_exists('packagings', $data);
            $packagings = $data['packagings'] ?? [];
            $brandName = $data['brand'] ?? null;

            unset($data['brand'], $data['packagings']);

            if ($brandName !== null) {
                $brand = MedicationBrand::firstOrCreate(['name' => $brandName]);
                $data['medication_brand_id'] = $brand->id;
            }

            $medication->update($data);

            if ($hasPackagings) {
                $medication->packagings()->delete();

                foreach ($packagings as $packagingData) {
                    $prices = $packagingData['prices'] ?? [];
                    unset($packagingData['prices']);

                    $packaging = $medication->packagings()->create($packagingData);

                    foreach ($prices as $priceData) {
                        $packaging->prices()->create([
                            ...$priceData,
                            'medication_id' => $medication->id,
                        ]);
                    }
                }
            }

            return $medication->fresh([
                'brand',
                'dci',
                'form',
                'route',
                'packagings.prices.insurance',
            ]);
        });
    }

    public function toggleStatus(Medication $medication, bool $isActive): Medication
    {
        $medication->update(['is_active' => $isActive]);

        return $medication->fresh();
    }

    public function delete(Medication $medication): bool
    {
        return (bool) $medication->delete();
    }
}
