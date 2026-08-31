<?php

namespace Database\Seeders;

use App\Models\MedicationForm;
use Illuminate\Database\Seeder;

class MedicationFormSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->data() as $name) {
            MedicationForm::updateOrCreate(['name' => $name]);
        }
    }

    /**
     * Liste des formes galéniques.
     */
    private function data(): array
    {
        return [
            // Formes orales solides
            'Comprimé',
            'Comprimé pelliculé',
            'Comprimé enrobé',
            'Comprimé effervescent',
            'Comprimé sécable',
            'Comprimé à libération prolongée',
            'Comprimé orodispersible',
            'Comprimé sublingual',
            'Gélule',
            'Capsule molle',
            'Poudre orale',
            'Poudre pour suspension buvable',
            'Sachet',
            'Granulés',
            'Dragée',
            'Pastille',

            // Formes orales liquides
            'Sirop',
            'Solution buvable',
            'Suspension buvable',
            'Émulsion buvable',
            'Gouttes buvables',
            'Élixir',

            // Formes injectables
            'Solution injectable',
            'Suspension injectable',
            'Poudre pour solution injectable',
            'Poudre pour suspension injectable',
            'Émulsion injectable',
            'Solution pour perfusion',
            'Poudre pour perfusion',

            // Formes rectales et vaginales
            'Suppositoire',
            'Ovule',
            'Capsule vaginale',
            'Comprimé vaginal',
            'Solution rectale',
            'Lavement',
            'Crème vaginale',

            // Formes cutanées / dermatologiques
            'Crème',
            'Pommade',
            'Gel',
            'Lotion',
            'Solution cutanée',
            'Poudre cutanée',
            'Patch transdermique',
            'Emplâtre',
            'Shampooing médicamenteux',
            'Savon médicamenteux',

            // Formes ophtalmiques
            'Collyre',
            'Pommade ophtalmique',
            'Gel ophtalmique',

            // Formes auriculaires
            'Solution auriculaire',
            'Gouttes auriculaires',

            // Formes nasales
            'Solution nasale',
            'Spray nasal',
            'Gouttes nasales',
            'Pommade nasale',

            // Formes inhalées / respiratoires
            'Aérosol doseur',
            'Poudre pour inhalation',
            'Solution pour inhalation par nébuliseur',
            'Inhalateur',

            // Autres formes
            'Implant',
            'Solution pour usage externe',
            'Gaz médicinal',
            'Vaccin injectable',
        ];
    }
}