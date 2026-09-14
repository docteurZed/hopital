<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UnitSeeder::class,
            RoleSeeder::class,
            PermissionSeeder::class,
            AccountingSeeder::class,
            UserSeeder::class,
            SettingSeeder::class,
            ConstanteSeeder::class,
            MedicalInfoSeeder::class,
            CareCatalogProfileSeeder::class,
            MedicationCategorySeeder::class,
            MedicationFormSeeder::class,
            MedicationRouteSeeder::class,
            // DemoDataSeeder::class,
        ]);
    }
}
