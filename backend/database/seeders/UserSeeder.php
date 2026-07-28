<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => config('mail.from.address')],
            [
                'first_name' => config('app.name'),
                'last_name' => 'Admin',
                'phone' => config('app.phone'),
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $adminRole = Role::findOrCreate(RoleEnum::SUPER_ADMINISTRATEUR->value);

        $admin->assignRole($adminRole);

        $unitIds = Unit::pluck('id')->toArray();
        if (!empty($unitIds)) {
            $admin->units()->syncWithoutDetaching($unitIds);
        }
    }
}
