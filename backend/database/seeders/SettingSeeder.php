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
            [
                'group' => 'clinique',
                'key' => 'require_consultation_diagnosis',
                'value' => '1',
                'type' => 'boolean',
                'label' => 'Diagnostic obligatoire à la clôture',
                'description' => 'Indique la règle clinique attendue lors de la finalisation d\'une consultation.',
            ],
            [
                'group' => 'stock',
                'key' => 'low_stock_threshold',
                'value' => '10',
                'type' => 'integer',
                'label' => 'Seuil de stock faible',
                'description' => 'Quantité à partir de laquelle un lot doit être surveillé.',
            ],
            [
                'group' => 'agenda',
                'key' => 'default_appointment_duration_minutes',
                'value' => '30',
                'type' => 'integer',
                'label' => 'Durée par défaut d\'un rendez-vous',
                'description' => 'Durée proposée pour les nouveaux rendez-vous.',
            ],
            [
                'group' => 'finance',
                'key' => 'require_cash_session_for_cash_payment',
                'value' => '1',
                'type' => 'boolean',
                'label' => 'Caisse obligatoire pour les espèces',
                'description' => 'Règle de contrôle appliquée aux encaissements en espèces.',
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
