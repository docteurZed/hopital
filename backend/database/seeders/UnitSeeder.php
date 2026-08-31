<?php

namespace Database\Seeders;

use App\Enums\ModuleTypeEnum;
use App\Enums\PrestationTypeEnum;
use App\Enums\UnitTypeEnum;
use App\Models\Prestation;
use App\Models\PrestationUnit;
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

        $pharmacy = Unit::query()->updateOrCreate(
            ['code' => 'PHARM'],
            [
                'name' => 'Pharmacie',
                'type' => UnitTypeEnum::MEDICO_TECHNIQUE,
                'description' => 'Unité de dispensation des médicaments et consommables.',
                'is_active' => true,
            ],
        );

        $dispensation = Prestation::query()->updateOrCreate(
            ['code' => 'PHARM-DISP-MED'],
            [
                'name' => 'Dispensation de médicament',
                'type' => PrestationTypeEnum::AUTRE,
                'module_type' => ModuleTypeEnum::NONE,
                'description' => 'Prestation technique par défaut utilisée pour rattacher les prescriptions de médicaments aux commandes de visite.',
                'is_active' => true,
            ],
        );

        $prestationUnit = PrestationUnit::query()->firstOrCreate([
            'prestation_id' => $dispensation->id,
            'unit_id' => $pharmacy->id,
        ], [
            'validity' => null,
        ]);

        \App\Models\OrderItem::query()
            ->whereNotNull('prescription_item_id')
            ->whereNull('prestation_unit_id')
            ->update(['prestation_unit_id' => $prestationUnit->id]);
    }
}
