<?php

namespace Database\Seeders;

use App\Enums\UnitTypeEnum;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!Unit::exists()) {
            Unit::create([
                'name' => 'Administration',
                'type' => UnitTypeEnum::ADMIN,
                'is_active' => true,
            ]);
        }
    }
}
