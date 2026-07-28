<?php

namespace App\Services\Admin;

use App\Enums\RoleEnum;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Services\File\FileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class UserService
{
    public function __construct(protected FileService $fileService) {}

    public function paginate(array $filters): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $roleGroup = $filters['role_group'] ?? null;

        $query = User::query()
            ->latest()
            ->with(['units', 'roles', 'permissions']);

        if ($search !== '') {
            $this->applyNormalizedSearch($query, $search);
        }

        if ($roleGroup) {
            $roles = $this->roleGroupValues($roleGroup);
            if (!empty($roles)) {
                $query->whereHas('roles', fn(Builder $builder) => $builder->whereIn('name', $roles));
            }
        }

        $perPage = (int) ($filters['per_page'] ?? 10);
        $paginator = $query->paginate($perPage)->withQueryString();

        return [
            'paginator' => $paginator,
            'stats' => $this->stats(),
            'role_counts' => $this->roleGroupCounts(),
        ];
    }

    public function find(int $id): User
    {
        return User::with(['units', 'roles', 'permissions'])->findOrFail($id);
    }

    public function create(array $data): User
    {
        $role = $data['role'] ?? null;
        $permissions = $data['permissions'] ?? [];
        $units = $data['units'] ?? [];
        $data['password'] = Hash::make('password');

        unset($data['role'], $data['permissions'], $data['units']);

        $user = User::create($data);

        if ($role) {
            $user->syncRoles([$role]);
        }

        $user->syncPermissions($permissions);

        if (!empty($units)) {
            $user->units()->sync($this->formatUnitsForSync($units));
        }

        return $user->fresh(['units', 'roles', 'permissions']);
    }

    public function update(array $data, User $user): User
    {
        $role = $data['role'] ?? null;
        $permissions = $data['permissions'] ?? [];
        $units = $data['units'] ?? [];

        unset($data['role'], $data['permissions'], $data['units']);

        $user->update($data);

        if ($role) {
            $user->syncRoles([$role]);
        }

        $user->syncPermissions($permissions);

        if (!empty($units)) {
            $user->units()->sync($this->formatUnitsForSync($units));
        }

        return $user->fresh(['units', 'roles', 'permissions']);
    }

    public function delete(User $user): bool
    {
        if ($user->profile_photo) {
            $this->fileService->delete($user->profile_photo);
        }

        return (bool) $user->delete();
    }

    public function toggleStatus(User $user, bool $isActive): User
    {
        $user->update(['is_active' => $isActive]);

        return $user->fresh(['units', 'roles', 'permissions']);
    }

    private function formatUnitsForSync(array $units): array
    {
        $sync = [];

        foreach ($units as $unit) {
            $unitId = $unit['id'] ?? $unit['unit_id'] ?? null;
            if (!$unitId) {
                continue;
            }

            $sync[$unitId] = [
                'responsibility' => $unit['responsibility'] ?? null,
                'is_primary' => (bool) ($unit['is_primary'] ?? false),
            ];
        }

        return $sync;
    }

    private function stats(): array
    {
        return [
            'total' => User::query()->count(),
            'active' => User::query()->where('is_active', true)->count(),
            'inactive' => User::query()->where('is_active', false)->count(),
            'clinical' => User::query()
                ->whereHas('roles', fn(Builder $builder) => $builder->whereIn('name', $this->roleGroupValues('clinical')))
                ->count(),
        ];
    }

    private function roleGroupCounts(): array
    {
        return [
            'clinical' => User::query()
                ->whereHas('roles', fn(Builder $builder) => $builder->whereIn('name', $this->roleGroupValues('clinical')))
                ->count(),
            'admin' => User::query()
                ->whereHas('roles', fn(Builder $builder) => $builder->whereIn('name', $this->roleGroupValues('admin')))
                ->count(),
            'tech' => User::query()
                ->whereHas('roles', fn(Builder $builder) => $builder->whereIn('name', $this->roleGroupValues('tech')))
                ->count(),
        ];
    }

    private function roleGroupValues(string $group): array
    {
        return match ($group) {
            'clinical' => [
                RoleEnum::MEDECIN->value,
                RoleEnum::INFIRMIER->value,
                RoleEnum::SAGE_FEMME->value,
                RoleEnum::LABORANTIN->value,
                RoleEnum::TECHNICIEN_RADIO->value,
                RoleEnum::PHARMACIEN->value,
            ],
            'admin' => [
                RoleEnum::SUPER_ADMINISTRATEUR->value,
                RoleEnum::ADMINISTRATEUR->value,
                RoleEnum::DIRECTION->value,
                RoleEnum::SECRETAIRE->value,
                RoleEnum::CAISSIER->value,
                RoleEnum::COMPTABLE->value,
            ],
            'tech' => [
                RoleEnum::INFORMATICIEN->value,
                RoleEnum::TECHNICIEN->value,
                RoleEnum::STAGIAIRE->value,
                RoleEnum::OBSERVATEUR->value,
            ],
            default => [],
        };
    }

    private function applyNormalizedSearch(Builder $query, string $search): void
    {
        $normalizedSearch = User::normalizeSearchValue($search);

        if ($normalizedSearch === '') {
            return;
        }

        if (Schema::hasColumn('users', 'search_index')) {
            $query->where('search_index', 'like', "%{$normalizedSearch}%");
            return;
        }

        $query->where(function (Builder $builder) use ($search) {
            $builder
                ->where('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('matricule', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%");
        });
    }
}
