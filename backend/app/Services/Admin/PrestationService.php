<?php

namespace App\Services\Admin;

use App\Enums\ModuleTypeEnum;
use App\Enums\PrestationTypeEnum;
use App\Models\CareCatalogProfile;
use App\Models\Prestation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
            ->withExists(['prestationUnits as has_price' => fn($q) => $q->whereHas('prices')])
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
            ->withExists(['prestationUnits as has_price' => fn($q) => $q->whereHas('prices')])
            ->with(['units'])
            ->get();
    }

    public function find(int $id): Prestation
    {
        return Prestation::withExists(['prestationUnits as has_price' => fn($q) => $q->whereHas('prices')])
            ->with(['units'])
            ->findOrFail($id);
    }

    public function create(array $data): Prestation
    {
        return DB::transaction(function () use ($data) {
            $unitIds = $data['unit_ids'] ?? [];
            $careProfile = $data['care_profile'] ?? null;
            unset($data['unit_ids'], $data['care_profile']);
            $data['module_type'] = $this->moduleTypeFor($data['type'] ?? null);

            $prestation = Prestation::create($data);

            if (!empty($unitIds)) {
                $prestation->units()->sync($unitIds);
            }

            $this->syncCareCatalogProfile($prestation, $careProfile);

            return $prestation->fresh(['units', 'careCatalogProfile']);
        });
    }

    public function update(array $data, Prestation $prestation): Prestation
    {
        return DB::transaction(function () use ($data, $prestation) {
            $unitIds = $data['unit_ids'] ?? [];
            $careProfile = $data['care_profile'] ?? null;
            unset($data['unit_ids'], $data['care_profile']);
            if (array_key_exists('type', $data)) {
                $data['module_type'] = $this->moduleTypeFor($data['type']);
            }

            $prestation->update($data);

            if (!empty($unitIds)) {
                $prestation->units()->sync($unitIds);
            } else {
                $prestation->units()->detach();
            }

            $this->syncActivationStatus($prestation);
            $this->syncCareCatalogProfile($prestation, $careProfile);

            return $prestation->fresh(['units', 'careCatalogProfile']);
        });
    }

    public function toggleStatus(Prestation $prestation, bool $isActive): Prestation
    {
        if ($isActive && !$prestation->hasAnyPrice()) {
            throw ValidationException::withMessages([
                'is_active' => 'Impossible d\'activer une prestation sans tarif.',
            ]);
        }

        $prestation->update(['is_active' => $isActive]);

        return $prestation->fresh(['units']);
    }

    public function syncActivationStatus(Prestation $prestation): Prestation
    {
        $prestation->update(['is_active' => $prestation->hasAnyPrice()]);

        return $prestation->fresh(['units']);
    }

    public function delete(Prestation $prestation): bool
    {
        return (bool) $prestation->delete();
    }

    private function moduleTypeFor(?string $type): string
    {
        return match ($type) {
            PrestationTypeEnum::CONSULTATION->value => ModuleTypeEnum::CONSULTATION->value,
            PrestationTypeEnum::LABORATOIRE->value => ModuleTypeEnum::LABORATORY->value,
            PrestationTypeEnum::IMAGERIE->value => ModuleTypeEnum::IMAGING->value,
            PrestationTypeEnum::SOIN->value, PrestationTypeEnum::CHIRURGIE->value => ModuleTypeEnum::CARE->value,
            PrestationTypeEnum::HOSPITALISATION->value => ModuleTypeEnum::HOSPITALIZATION->value,
            default => ModuleTypeEnum::NONE->value,
        };
    }

    private function syncCareCatalogProfile(Prestation $prestation, ?array $profile): void
    {
        if ($prestation->type !== PrestationTypeEnum::SOIN || $profile === null) {
            return;
        }

        CareCatalogProfile::query()->updateOrCreate(
            ['prestation_id' => $prestation->id],
            $profile,
        );
    }
}
