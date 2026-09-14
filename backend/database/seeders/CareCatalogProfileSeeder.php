<?php

namespace Database\Seeders;

use App\Enums\PrestationTypeEnum;
use App\Models\CareCatalogProfile;
use App\Models\Prestation;
use Illuminate\Database\Seeder;

class CareCatalogProfileSeeder extends Seeder
{
    public function run(): void
    {
        Prestation::query()
            ->where('type', PrestationTypeEnum::SOIN->value)
            ->each(function (Prestation $prestation): void {
                CareCatalogProfile::query()->firstOrCreate([
                    'prestation_id' => $prestation->id,
                ]);
            });
    }
}
