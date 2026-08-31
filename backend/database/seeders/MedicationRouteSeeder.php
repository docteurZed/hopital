<?php

namespace Database\Seeders;

use App\Models\MedicationRoute;
use Illuminate\Database\Seeder;

class MedicationRouteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->data() as $name) {
            MedicationRoute::updateOrCreate(['name' => $name]);
        }
    }

    /**
     * Liste des voies d'administration.
     */
    private function data(): array
    {
        return [
            // Voie orale
            'Orale',
            'Sublinguale',
            'Buccale (gingivale/jugale)',

            // Voies parentérales
            'Intraveineuse',
            'Intramusculaire',
            'Sous-cutanée',
            'Intradermique',
            'Intra-artérielle',
            'Intrathécale',
            'Intra-osseuse',
            'Intra-articulaire',
            'Épidurale',

            // Voie rectale et vaginale
            'Rectale',
            'Vaginale',

            // Voies locales / cutanées
            'Cutanée (topique)',
            'Voie transdermique',

            // Voies ORL / respiratoires
            'Nasale',
            'Inhalée (pulmonaire)',
            'Auriculaire',

            // Voie ophtalmique
            'Ophtalmique',

            // Autres
            'Urétrale',
            'Intravésicale',
            'Intraoculaire',
            'Intracardiaque',
            'Sous-arachnoïdienne',
        ];
    }
}