<?php

namespace Database\Seeders;

use App\Models\MedicalInfo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedicalInfoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            foreach ($this->medicalInfos() as $definition) {
                MedicalInfo::updateOrCreate(
                    ['code' => $definition['code']],
                    $definition
                );
            }
        });
    }

    /**
     * Jeu de données de base pour le dossier médical du patient.
     */
    protected function medicalInfos(): array
    {
        return [

            // ============================================================
            // GROUPE SANGUIN
            // ============================================================
            [
                'code' => 'groupe-sanguin',
                'label' => 'Groupe sanguin',
                'type' => 'select',
                'options' => ['A', 'B', 'AB', 'O'],
                'is_active' => true,
                'group' => 'Groupage sanguin - Rhésus',
            ],

            [
                'code' => 'rhesus',
                'label' => 'Rhésus',
                'type' => 'select',
                'options' => ['+', '-'],
                'is_active' => true,
                'group' => 'Groupage sanguin - Rhésus',
            ],

            // ============================================================
            // ANTÉCÉDENTS PERSONNELS (médicaux, chirurgicaux, gynéco-obstétricaux confondus)
            // ============================================================
            [
                'code' => 'atcd-personnels',
                'label' => 'Antécédents médicaux',
                'type' => 'long_text',
                'options' => [],
                'is_active' => true,
                'group' => 'Antécédents personnels',
            ],
            [
                'code' => 'atcd-chirurgicaux',
                'label' => 'Antécédents chirurgicaux',
                'type' => 'long_text',
                'options' => [],
                'is_active' => true,
                'group' => 'Antécédents personnels',
            ],
            [
                'code' => 'atcd-gyneco-obstetricaux',
                'label' => 'Antécédents gynéco-obstétricaux',
                'type' => 'long_text',
                'options' => [],
                'is_active' => true,
                'group' => 'Antécédents personnels',
            ],

            // ============================================================
            // ALLERGIES
            // ============================================================
            [
                'code' => 'allergies',
                'label' => 'Allergies connues',
                'type' => 'long_text',
                'options' => [],
                'is_active' => true,
                'group' => 'Allergies',
            ],

            // ============================================================
            // ANTÉCÉDENTS FAMILIAUX
            // ============================================================
            [
                'code' => 'atcd-familiaux',
                'label' => 'Antécédent familial notable',
                'type' => 'long_text',
                'options' => [],
                'is_active' => true,
                'group' => 'Antécédents familiaux',
            ],

            // ============================================================
            // HABITUDES DE VIE
            // ============================================================
            [
                'code' => 'habitude-tabac',
                'label' => 'Tabagisme',
                'type' => 'select',
                'options' => ['Non-fumeur', 'Fumeur actif', 'Ex-fumeur'],
                'is_active' => true,
                'group' => 'Habitudes de vie',
            ],
            [
                'code' => 'habitude-alcool',
                'label' => 'Consommation d\'alcool',
                'type' => 'select',
                'options' => ['Jamais', 'Occasionnelle', 'Régulière'],
                'is_active' => true,
                'group' => 'Habitudes de vie',
            ],
            [
                'code' => 'habitude-profession',
                'label' => 'Profession',
                'type' => 'text',
                'options' => [],
                'is_active' => true,
                'group' => 'Habitudes de vie',
            ],

            // ============================================================
            // TRAITEMENT EN COURS
            // ============================================================
            [
                'code' => 'traitement-en-cours',
                'label' => 'Traitement médical en cours',
                'type' => 'long_text',
                'options' => [],
                'is_active' => true,
                'group' => 'Traitement en cours',
            ],

            // ============================================================
            // AUTRES
            // ============================================================
            [
                'code' => 'autres-infos',
                'label' => 'Autres informations médicales pertinentes',
                'type' => 'long_text',
                'options' => [],
                'is_active' => true,
                'group' => 'Autres',
            ],

        ];
    }
}
