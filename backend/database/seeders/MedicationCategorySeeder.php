<?php

namespace Database\Seeders;

use App\Models\MedicationCategory;
use App\Models\MedicationDci;
use Illuminate\Database\Seeder;

class MedicationCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->data() as $categoryName => $content) {
            $this->createCategoryTree($categoryName, $content, null);
        }
    }

    private function createCategoryTree(string $name, array $content, ?int $parentId): void
    {
        /** @var MedicationCategory $category */
        $category = MedicationCategory::updateOrCreate(
            ['name' => $name],
            ['parent_id' => $parentId]
        );

        if ($this->isDciList($content)) {
            foreach ($content as $dciName) {
                MedicationDci::updateOrCreate(
                    ['name' => $dciName],
                    ['medication_category_id' => $category->id]
                );
            }
            return;
        }

        foreach ($content as $childName => $childContent) {
            $this->createCategoryTree($childName, $childContent, $category->id);
        }
    }

    private function isDciList(array $content): bool
    {
        if (empty($content)) {
            return true;
        }

        return array_is_list($content) && is_string(reset($content));
    }

    private function data(): array
    {
        return [

            'Antibiotiques' => [
                'Bêta-lactamines' => [
                    'Pénicillines' => [
                        'Amoxicilline', 'Ampicilline', 'Oxacilline', 'Cloxacilline',
                        'Pénicilline G (Benzylpénicilline)', 'Pénicilline V (Phénoxyméthylpénicilline)',
                        'Pipéracilline', 'Ticarcilline',
                        'Amoxicilline/Acide clavulanique', 'Pipéracilline/Tazobactam',
                    ],
                    'Céphalosporines' => [
                        'Céfalexine', 'Céfadroxil', 'Céfazoline', 'Céfuroxime',
                        'Céfixime', 'Céfotaxime', 'Ceftriaxone', 'Ceftazidime',
                        'Céfépime', 'Céfpodoxime', 'Céfaclor',
                    ],
                    'Carbapénèmes' => ['Imipénème', 'Méropénème', 'Ertapénème', 'Doripénème'],
                    'Monobactames' => ['Aztréonam'],
                ],
                'Macrolides et apparentés' => [
                    'Érythromycine', 'Azithromycine', 'Clarithromycine', 'Spiramycine',
                    'Roxithromycine', 'Josamycine', 'Clindamycine', 'Lincomycine',
                ],
                'Aminosides' => [
                    'Gentamicine', 'Amikacine', 'Streptomycine', 'Tobramycine',
                    'Nétilmicine', 'Kanamycine',
                ],
                'Quinolones et fluoroquinolones' => [
                    'Acide nalidixique', 'Ciprofloxacine', 'Ofloxacine',
                    'Lévofloxacine', 'Moxifloxacine', 'Norfloxacine',
                ],
                'Cyclines' => ['Tétracycline', 'Doxycycline', 'Minocycline'],
                'Sulfamides antibactériens' => [
                    'Sulfaméthoxazole/Triméthoprime (Cotrimoxazole)', 'Sulfadiazine',
                ],
                'Glycopeptides' => ['Vancomycine', 'Teicoplanine'],
                'Nitro-imidazolés' => ['Métronidazole', 'Tinidazole', 'Secnidazole', 'Ornidazole'],
                'Polypeptides' => ['Colistine', 'Polymyxine B', 'Bacitracine'],
                'Phénicolés' => ['Chloramphénicol', 'Thiamphénicol'],
                'Antituberculeux' => [
                    'Isoniazide', 'Rifampicine', 'Pyrazinamide', 'Éthambutol', 'Rifabutine',
                ],
                'Antilépreux' => ['Dapsone', 'Clofazimine'],
            ],

            'Antipaludiques' => [
                'Chloroquine', 'Artéméther/Luméfantrine', 'Artésunate', 'Quinine',
                'Méfloquine', 'Sulfadoxine/Pyriméthamine', 'Amodiaquine', 'Primaquine',
            ],

            'Antifongiques' => [
                'Fluconazole', 'Itraconazole', 'Kétoconazole', 'Griséofulvine',
                'Nystatine', 'Amphotéricine B', 'Terbinafine', 'Clotrimazole',
                'Miconazole', 'Voriconazole',
            ],

            'Antiviraux' => [
                'Aciclovir', 'Valaciclovir', 'Oseltamivir', 'Ribavirine',
                'Lamivudine', 'Zidovudine', 'Ténofovir', 'Efavirenz',
                'Névirapine', 'Lopinavir/Ritonavir', 'Dolutégravir',
            ],

            'Antihelminthiques' => [
                'Albendazole', 'Mébendazole', 'Praziquantel', 'Ivermectine',
                'Niclosamide', 'Pyrantel',
            ],

            'Antiseptiques et désinfectants' => [
                'Chlorhexidine', 'Povidone iodée', 'Alcool éthylique',
                'Eau oxygénée', 'Permanganate de potassium',
            ],

            'Antalgiques palier 1' => [
                'Paracétamol', 'Acide acétylsalicylique (Aspirine)', 'Néfopam',
            ],

            'Antalgiques palier 2' => [
                'Tramadol', 'Codéine', 'Codéine/Paracétamol', 'Tramadol/Paracétamol',
            ],

            'Antalgiques palier 3' => [
                'Morphine', 'Fentanyl', 'Oxycodone', 'Péthidine',
                'Buprénorphine', 'Hydromorphone',
            ],

            'Anti-inflammatoires non stéroïdiens (AINS)' => [
                'Ibuprofène', 'Diclofénac', 'Kétoprofène', 'Naproxène',
                'Piroxicam', 'Méloxicam', 'Indométacine', 'Célécoxib',
                'Acide méfénamique', 'Nimésulide',
            ],

            'Antispasmodiques' => [
                'Phloroglucinol', 'Butylhyoscine (Scopolamine butylbromure)',
                'Alvérine', 'Papavérine',
            ],

            'Antihypertenseurs' => [
                "Inhibiteurs de l'enzyme de conversion (IEC)" => [
                    'Captopril', 'Énalapril', 'Lisinopril', 'Périndopril', 'Ramipril',
                ],
                "Antagonistes des récepteurs de l'angiotensine II (ARA II)" => [
                    'Losartan', 'Valsartan', 'Irbésartan', 'Candésartan', 'Telmisartan',
                ],
                'Bêtabloquants' => [
                    'Aténolol', 'Bisoprolol', 'Propranolol', 'Métoprolol',
                    'Carvédilol', 'Nébivolol',
                ],
                'Inhibiteurs calciques' => [
                    'Amlodipine', 'Nifédipine', 'Diltiazem', 'Vérapamil', 'Félodipine',
                ],
                'Antihypertenseurs centraux' => ['Méthyldopa', 'Clonidine'],
                'Alpha-bloquants' => ['Prazosine', 'Doxazosine'],
            ],

            'Diurétiques' => [
                'Furosémide', 'Hydrochlorothiazide', 'Spironolactone',
                'Indapamide', 'Bumétanide', 'Amiloride',
            ],

            'Antiarythmiques' => [
                'Amiodarone', 'Lidocaïne (antiarythmique)', 'Digoxine',
                'Flécaïnide', 'Propafénone',
            ],

            'Hypolipémiants' => [
                'Simvastatine', 'Atorvastatine', 'Rosuvastatine',
                'Pravastatine', 'Fénofibrate', 'Ézétimibe',
            ],

            'Vasodilatateurs et antiangineux' => [
                'Trinitrine (Nitroglycérine)', 'Isosorbide dinitrate', 'Molsidomine',
            ],

            'Veinotoniques' => ['Diosmine', 'Troxérutine'],

            'Antidépresseurs' => [
                'Inhibiteurs sélectifs de la recapture de la sérotonine (ISRS)' => [
                    'Fluoxétine', 'Sertraline', 'Paroxétine', 'Citalopram', 'Escitalopram',
                ],
                'Inhibiteurs de la recapture de la sérotonine-noradrénaline (IRSNA)' => [
                    'Venlafaxine', 'Duloxétine',
                ],
                'Tricycliques' => ['Amitriptyline', 'Imipramine', 'Clomipramine'],
                'IMAO' => ['Moclobémide'],
            ],

            'Anxiolytiques' => [
                'Diazépam', 'Alprazolam', 'Lorazépam', 'Bromazépam',
                'Oxazépam', 'Clonazépam', 'Buspirone',
            ],

            'Hypnotiques' => ['Zolpidem', 'Zopiclone', 'Midazolam'],

            'Antipsychotiques' => [
                'Typiques (1ère génération)' => ['Halopéridol', 'Chlorpromazine', 'Lévomépromazine'],
                'Atypiques (2ème génération)' => [
                    'Rispéridone', 'Olanzapine', 'Quétiapine', 'Aripiprazole', 'Clozapine',
                ],
            ],

            'Thymorégulateurs' => ['Lithium (carbonate)', 'Valproate de sodium'],

            'Antiépileptiques' => [
                'Acide valproïque', 'Carbamazépine', 'Phénytoïne', 'Phénobarbital',
                'Lamotrigine', 'Lévétiracétam', 'Gabapentine', 'Topiramate',
            ],

            'Antiparkinsoniens' => [
                'Lévodopa/Carbidopa', 'Bromocriptine', 'Sélégiline', 'Trihexyphénidyle',
            ],

            'Anesthésiques' => [
                'Lidocaïne (anesthésique local)', 'Bupivacaïne', 'Propofol',
                'Kétamine', 'Thiopental',
            ],

            'Myorelaxants' => ['Baclofène', 'Thiocolchicoside', 'Tizanidine'],

            'Antidiabétiques' => [
                'Biguanides' => ['Metformine'],
                'Sulfamides hypoglycémiants' => ['Glibenclamide', 'Gliclazide', 'Glimépiride'],
                'Insulines' => [
                    'Insuline rapide', 'Insuline NPH', 'Insuline glargine',
                    'Insuline détémir', 'Insuline lispro',
                ],
                'Inhibiteurs de la DPP-4' => ['Sitagliptine', 'Vildagliptine'],
                'Analogues du GLP-1' => ['Liraglutide', 'Sémaglutide'],
                'Inhibiteurs du SGLT2' => ['Dapagliflozine', 'Empagliflozine'],
            ],

            'Hormones thyroïdiennes et antithyroïdiens' => [
                'Lévothyroxine', 'Carbimazole', 'Propylthiouracile',
            ],

            'Corticostéroïdes' => [
                'Prednisone', 'Prednisolone', 'Dexaméthasone', 'Hydrocortisone',
                'Méthylprednisolone', 'Bétaméthasone',
            ],

            'Hormones sexuelles et contraceptifs' => [
                'Éthinylestradiol/Lévonorgestrel', 'Progestérone', 'Testostérone', 'Estradiol',
            ],

            'Antiulcéreux' => [
                'Inhibiteurs de la pompe à protons (IPP)' => [
                    'Oméprazole', 'Ésoméprazole', 'Pantoprazole', 'Lansoprazole',
                ],
                'Anti-histaminiques H2' => ['Ranitidine', 'Famotidine', 'Cimétidine'],
                'Antiacides' => ['Hydroxyde d’aluminium', 'Hydroxyde de magnésium'],
            ],

            'Antiémétiques' => [
                'Métoclopramide', 'Dompéridone', 'Ondansétron', 'Métopimazine',
            ],

            'Laxatifs' => ['Lactulose', 'Macrogol', 'Bisacodyl', 'Huile de paraffine'],

            'Antidiarrhéiques' => ['Lopéramide', 'Racécadotril', 'Charbon activé'],

            'Antispasmodiques digestifs' => ['Phloroglucinol', 'Trimébutine'],

            'Hépatoprotecteurs' => ['Silymarine', 'Acide ursodésoxycholique'],

            'Bronchodilatateurs' => [
                'Salbutamol', 'Terbutaline', 'Ipratropium', 'Théophylline',
                'Formotérol', 'Salmétérol',
            ],

            'Corticoïdes inhalés' => ['Béclométasone', 'Budésonide', 'Fluticasone'],

            'Antitussifs' => ['Dextrométhorphane', 'Codéine (antitussif)', 'Pholcodine'],

            'Mucolytiques et expectorants' => ['Acétylcystéine', 'Ambroxol', 'Carbocistéine'],

            'Antihistaminiques' => [
                'Cétirizine', 'Loratadine', 'Desloratadine', 'Chlorphéniramine',
                'Prométhazine', 'Hydroxyzine',
            ],

            'Anticoagulants' => [
                'Antivitamines K' => ['Warfarine', 'Acénocoumarol'],
                'Héparines' => ['Héparine non fractionnée', 'Énoxaparine', 'Daltéparine'],
                'Anticoagulants oraux directs' => ['Rivaroxaban', 'Apixaban', 'Dabigatran'],
            ],

            'Antiagrégants plaquettaires' => [
                'Aspirine (antiagrégant)', 'Clopidogrel', 'Ticagrélor',
            ],

            'Antianémiques' => [
                'Sulfate ferreux', 'Acide folique', 'Vitamine B12 (Cyanocobalamine)',
                'Érythropoïétine',
            ],

            'Vitamines et compléments' => [
                'Vitamine C', 'Vitamine D', 'Vitamine A', 'Vitamine E',
                'Vitamine B1 (Thiamine)', 'Vitamine B6', 'Complexe vitaminique B',
                'Calcium (carbonate/gluconate)', 'Magnésium', 'Zinc',
            ],

            'Antinéoplasiques' => [
                'Méthotrexate', '5-Fluorouracile', 'Cyclophosphamide', 'Cisplatine',
                'Doxorubicine', 'Vincristine', 'Tamoxifène',
            ],

            'Immunosuppresseurs' => [
                'Ciclosporine', 'Tacrolimus', 'Azathioprine', 'Mycophénolate mofétil',
            ],
        ];
    }
}