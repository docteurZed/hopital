<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'group' => 'general',
                'key' => 'name',
                'value' => config('app.name'),
                'type' => 'string',
                'label' => 'Nom de l\'établissement',
                'description' => 'Nom officiel affiché sur les documents et interfaces.',
            ],
            [
                'group' => 'general',
                'key' => 'phone',
                'value' => config('app.phone') ?? null,
                'type' => 'string',
                'label' => 'Téléphone',
                'description' => 'Numéro de téléphone principal.',
            ],
            [
                'group' => 'general',
                'key' => 'email',
                'value' => config('mail.from.address') ?? null,
                'type' => 'string',
                'label' => 'Adresse email',
                'description' => 'Adresse email officielle de l\'établissement.',
            ],
            [
                'group' => 'general',
                'key' => 'address',
                'value' => config('app.address') ?? null,
                'type' => 'string',
                'label' => 'Adresse',
                'description' => 'Adresse complète de l\'établissement.',
            ],
            [
                'group' => 'legal_infos',
                'key' => 'agreement_number',
                'value' => null,
                'type' => 'string',
                'label' => 'Numéro de l\'agrément',
                'description' => 'Numéro de l\'agrément de l\'établissement.',
            ],
            [
                'group' => 'facturation',
                'key' => 'currency_code',
                'value' => 'XOF',
                'type' => 'string',
                'label' => 'Code devise',
                'description' => 'Code ISO de la devise utilisée pour la facturation.',
            ],
            [
                'group' => 'facturation',
                'key' => 'nif',
                'value' => null,
                'type' => 'string',
                'label' => 'NIF',
                'description' => 'Numéro d\'identification fiscale.',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                [
                    'group' => $setting['group'],
                    'key' => $setting['key'],
                ],
                [
                    'value' => $setting['value'],
                    'type' => $setting['type'],
                    'label' => $setting['label'],
                    'description' => $setting['description'],
                ]
            );
        }
    }
}
