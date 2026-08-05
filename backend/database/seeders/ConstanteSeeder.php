<?php

namespace Database\Seeders;

use App\Models\Constante;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ConstanteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            foreach ($this->constantes() as $definition) {
                $ranges = $definition['ranges'] ?? [];
                unset($definition['ranges']);

                $constante = Constante::updateOrCreate(
                    ['code' => $definition['code']],
                    $definition
                );

                $constante->ranges()->delete();

                foreach ($ranges as $range) {
                    $constante->ranges()->create($range);
                }
            }
        });
    }

    protected function constantes(): array
    {
        return [

            // ------- Température corporelle -------
            [
                'code' => 'temperature',
                'name' => 'Température corporelle',
                'unit' => '°C',
                'description' => 'Température corporelle centrale. Seuil de fièvre au-delà de 38°C.',
                'is_active' => true,
                'ranges' => [
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 0,
                        'max_age_days' => null,
                        'reference_type' => 'range',
                        'reference_min' => 36.5,
                        'reference_max' => 37.5,
                    ],
                ],
            ],

            // ------- Tension artérielle systolique -------
            [
                'code' => 'tas',
                'name' => 'Tension artérielle systolique',
                'unit' => 'mmHg',
                'description' => 'Pression artérielle systolique de repos.',
                'is_active' => true,
                'ranges' => [
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 0,
                        'max_age_days' => 30, // nouveau-né
                        'reference_type' => 'range',
                        'reference_min' => 60,
                        'reference_max' => 90,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 31,
                        'max_age_days' => 365 * 12, // enfant
                        'reference_type' => 'range',
                        'reference_min' => 80,
                        'reference_max' => 110,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => (365 * 12) + 1, // adolescent / adulte
                        'max_age_days' => null,
                        'reference_type' => 'range',
                        'reference_min' => 90,
                        'reference_max' => 120,
                    ],
                ],
            ],

            // ------- Tension artérielle diastolique -------
            [
                'code' => 'tad',
                'name' => 'Tension artérielle diastolique',
                'unit' => 'mmHg',
                'description' => 'Pression artérielle diastolique de repos.',
                'is_active' => true,
                'ranges' => [
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 0,
                        'max_age_days' => 30,
                        'reference_type' => 'range',
                        'reference_min' => 30,
                        'reference_max' => 60,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 31,
                        'max_age_days' => 365 * 12,
                        'reference_type' => 'range',
                        'reference_min' => 50,
                        'reference_max' => 70,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => (365 * 12) + 1,
                        'max_age_days' => null,
                        'reference_type' => 'range',
                        'reference_min' => 60,
                        'reference_max' => 80,
                    ],
                ],
            ],

            // ------- Fréquence respiratoire -------
            [
                'code' => 'fr',
                'name' => 'Fréquence respiratoire',
                'unit' => 'cycles/min',
                'description' => 'Nombre de cycles respiratoires par minute.',
                'is_active' => true,
                'ranges' => [
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 0,
                        'max_age_days' => 30, // nouveau-né
                        'reference_type' => 'range',
                        'reference_min' => 30,
                        'reference_max' => 60,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 31,
                        'max_age_days' => 365, // nourrisson
                        'reference_type' => 'range',
                        'reference_min' => 20,
                        'reference_max' => 40,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 366,
                        'max_age_days' => 365 * 12, // enfant
                        'reference_type' => 'range',
                        'reference_min' => 20,
                        'reference_max' => 30,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => (365 * 12) + 1, // adulte
                        'max_age_days' => null,
                        'reference_type' => 'range',
                        'reference_min' => 12,
                        'reference_max' => 20,
                    ],
                ],
            ],

            // ------- Fréquence cardiaque -------
            [
                'code' => 'fc',
                'name' => 'Fréquence cardiaque',
                'unit' => 'bpm',
                'description' => 'Nombre de battements cardiaques par minute.',
                'is_active' => true,
                'ranges' => [
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 0,
                        'max_age_days' => 30, // nouveau-né
                        'reference_type' => 'range',
                        'reference_min' => 120,
                        'reference_max' => 160,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 31,
                        'max_age_days' => 365, // nourrisson
                        'reference_type' => 'range',
                        'reference_min' => 100,
                        'reference_max' => 140,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 366,
                        'max_age_days' => 365 * 12, // enfant
                        'reference_type' => 'range',
                        'reference_min' => 70,
                        'reference_max' => 120,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => (365 * 12) + 1, // adulte
                        'max_age_days' => null,
                        'reference_type' => 'range',
                        'reference_min' => 70,
                        'reference_max' => 100,
                    ],
                    [
                        'gender' => 'both',
                        'period' => 'fetal',
                        'min_age_days' => 8 * 7,  // 8 SA
                        'max_age_days' => null,
                        'reference_type' => 'range',
                        'reference_min' => 120,
                        'reference_max' => 160,
                    ],
                ],
            ],

            // ------- IMC (Indice de Masse Corporelle) -------
            [
                'code' => 'imc',
                'name' => 'Indice de Masse Corporelle (IMC)',
                'unit' => 'kg/m²',
                'description' => 'Rapport poids/taille² utilisé pour évaluer la corpulence chez l\'adulte.',
                'is_active' => true,
                'ranges' => [
                    [
                        'gender' => 'both',
                        'period' => 'postnatal',
                        'min_age_days' => 365 * 18, // adulte uniquement
                        'max_age_days' => null,
                        'reference_type' => 'range',
                        'reference_min' => 18,
                        'reference_max' => 25,
                    ],
                ],
            ],

        ];
    }
}
