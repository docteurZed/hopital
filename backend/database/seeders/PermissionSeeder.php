<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (PermissionEnum::cases() as $permissionEnum) {

            $permission = Permission::findOrCreate($permissionEnum->value);

            foreach ($permissionEnum->roles() as $roleEnum) {

                $role = Role::findByName($roleEnum->value);

                $role->givePermissionTo($permission);
            }
        }
    }
}
