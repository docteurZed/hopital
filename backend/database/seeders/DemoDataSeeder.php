<?php

namespace Database\Seeders;

use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\CareExecution;
use App\Models\ClinicalFormTemplate;
use App\Models\ClinicalFormValue;
use App\Models\Consultation;
use App\Models\Encounter;
use App\Models\EpisodeOfCare;
use App\Models\HospitalBed;
use App\Models\HospitalBedAssignment;
use App\Models\HospitalRoom;
use App\Models\Hospitalization;
use App\Models\ImagingReport;
use App\Models\Insurance;
use App\Models\Medication;
use App\Models\MedicationBrand;
use App\Models\MedicationCategory;
use App\Models\MedicationDci;
use App\Models\MedicationForm;
use App\Models\MedicationRoute;
use App\Models\PharmacyStock;
use App\Models\ExamParameter;
use App\Models\LaboratoryResult;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prestation;
use App\Models\PrestationUnit;
use App\Models\PrestationUnitPrice;
use App\Models\Unit;
use App\Models\User;
use App\Services\Admin\AccountingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $admin = User::query()->firstOrFail();
            $units = $this->createUnits();
            $staff = $this->createStaff($admin, $units);
            $services = $this->createServices($units);
            $this->createClinicalTemplates($units, $services);
            $this->createCareProfiles($services);
            $this->createMedicationStock();
            $insurance = Insurance::query()->create([
                'code' => 'MUT-DEMO',
                'name' => 'Mutuelle Santé Démonstration',
                'phone' => '+228 90 00 00 00',
                'is_active' => true,
            ]);

            $patients = collect([
                ['first_name' => 'Awa', 'last_name' => 'KOMI', 'gender' => 'female', 'birth_date' => '1987-04-12', 'phone' => '90000001'],
                ['first_name' => 'Koffi', 'last_name' => 'ADJOVI', 'gender' => 'male', 'birth_date' => '1975-10-22', 'phone' => '90000002'],
                ['first_name' => 'Mireille', 'last_name' => 'MENSAH', 'gender' => 'female', 'birth_date' => '1993-06-08', 'phone' => '90000003'],
                ['first_name' => 'Jean', 'last_name' => 'TCHALLA', 'gender' => 'male', 'birth_date' => '1964-01-30', 'phone' => '90000004'],
                ['first_name' => 'Sena', 'last_name' => 'AKAKPO', 'gender' => 'female', 'birth_date' => '2018-09-18', 'phone' => '90000005'],
            ]);

            $firstNames = ['Adjo', 'Ama', 'Yawa', 'Akou', 'Kossi', 'Kodjo', 'Komlan', 'Sika', 'Eyram', 'Mawuli'];
            $lastNames = ['AGBODJAN', 'DOSSOU', 'GNAKADJA', 'KOUASSI', 'LAWSON', 'N' . "'" . 'DA', 'SOSSOU', 'TETE', 'VODUNON', 'YAO'];
            for ($index = 6; $index <= 48; $index++) {
                $patients->push([
                    'first_name' => $firstNames[($index - 6) % count($firstNames)],
                    'last_name' => $lastNames[($index - 6) % count($lastNames)],
                    'gender' => $index % 2 === 0 ? 'female' : 'male',
                    'birth_date' => now()->subYears(18 + ($index % 55))->subDays($index * 11)->toDateString(),
                    'phone' => '91' . str_pad((string) $index, 6, '0', STR_PAD_LEFT),
                    'address' => 'Lomé',
                ]);
            }
            $patients = $patients->map(fn (array $data) => Patient::query()->create($data));

            $patients->first()->insurances()->attach($insurance->id, [
                'reference' => 'MSD-0001',
                'is_primary' => true,
                'is_active' => true,
                'valid_from' => now()->subYear()->toDateString(),
                'valid_until' => now()->addYear()->toDateString(),
            ]);

            $this->createConsultationJourney($patients[0], $staff['doctor'], $units['consultation'], $services['consultation']);
            $this->createLaboratoryJourney($patients[1], $staff['laboratory'], $units['laboratory'], $services['laboratory']);
            $this->createImagingJourney($patients[2], $staff['imaging'], $units['imaging'], $services['imaging']);
            $this->createImagingJourney($patients[5], $staff['midwife'], $units['maternity'], $services['obstetric_ultrasound']);
            $this->createCareJourney($patients[3], $staff['nurse'], $units['consultation'], $services['care']);
            $this->createHospitalizationJourney($patients[4], $staff['doctor'], $units['hospitalization'], $services['hospitalization']);

            foreach ($patients->slice(6, 14) as $index => $patient) {
                $this->createConsultationJourney($patient, $staff['doctor'], $units['consultation'], $services['consultation']);
                $this->createCareJourney($patient, $staff['nurse'], $units['consultation'], $services['care'], $index % 2 === 0 ? 'completed' : 'started');
                $this->createHospitalizationJourney($patient, $staff['doctor_pediatrics'], $units['hospitalization'], $services['hospitalization'], $index + 2);
            }

            foreach ($patients->slice(5) as $index => $patient) {
                $unit = $index % 3 === 0 ? $units['consultation'] : ($index % 3 === 1 ? $units['laboratory'] : $units['maternity']);
                $service = $index % 3 === 0 ? $services['consultation'] : ($index % 3 === 1 ? $services['laboratory'] : $services['obstetric_ultrasound']);
                [$visit, $item] = $this->journey($patient, $staff['doctor'], $unit, $service, $index % 4 === 0 ? 'waiting' : 'in_progress');
                if ($index % 4 === 0) {
                    $item->update(['workflow_status' => 'ready', 'performed_by' => null]);
                }
            }
        });
    }

    private function createUnits(): array
    {
        return [
            'consultation' => Unit::query()->create(['name' => 'Consultations générales', 'code' => 'CONS-GEN', 'type' => 'clinic', 'is_active' => true]),
            'laboratory' => Unit::query()->create(['name' => 'Laboratoire', 'code' => 'LABO', 'type' => 'medico_technique', 'is_active' => true]),
            'imaging' => Unit::query()->create(['name' => 'Imagerie', 'code' => 'IMAGE', 'type' => 'medico_technique', 'is_active' => true]),
            'hospitalization' => Unit::query()->create(['name' => 'Pédiatrie', 'code' => 'PED', 'type' => 'clinic', 'is_active' => true]),
            'maternity' => Unit::query()->create(['name' => 'Maternité', 'code' => 'MAT', 'type' => 'clinic', 'is_active' => true]),
            'emergency' => Unit::query()->create(['name' => 'Urgences', 'code' => 'URG', 'type' => 'clinic', 'is_active' => true]),
            'surgery' => Unit::query()->create(['name' => 'Bloc opératoire', 'code' => 'BLOC', 'type' => 'clinic', 'is_active' => true]),
            'cardiology' => Unit::query()->create(['name' => 'Cardiologie', 'code' => 'CARD', 'type' => 'clinic', 'is_active' => true]),
            'dentistry' => Unit::query()->create(['name' => 'Odontologie', 'code' => 'DENT', 'type' => 'clinic', 'is_active' => true]),
            'cashier' => Unit::query()->create(['name' => 'Caisse', 'code' => 'CAISSE', 'type' => 'admin', 'is_active' => true]),
            'records' => Unit::query()->create(['name' => 'Accueil et dossiers', 'code' => 'ACCUEIL', 'type' => 'admin', 'is_active' => true]),
        ];
    }

    private function createServices(array $units): array
    {
        $definitions = [
            'consultation' => ['Consultation médecine générale', 'consultation', 'consultation', $units['consultation'], 10000],
            'laboratory' => ['NFS - Numération formule sanguine', 'laboratoire', 'laboratory', $units['laboratory'], 7500],
            'imaging' => ['Radiographie thoracique', 'imagerie', 'imaging', $units['imaging'], 15000],
            'care' => ['Pansement simple', 'soin', 'care', $units['consultation'], 3500],
            'hospitalization' => ['Hospitalisation pédiatrique', 'hospitalisation', 'hospitalization', $units['hospitalization'], 25000],
            'obstetric_ultrasound' => ['Échographie obstétricale', 'imagerie', 'imaging', $units['maternity'], 20000],
        ];

        $services = [];
        foreach ($definitions as $key => [$name, $type, $module, $unit, $price]) {
            $prestation = Prestation::query()->create(['name' => $name, 'type' => $type, 'module_type' => $module, 'is_active' => true]);
            $prestationUnit = PrestationUnit::query()->create(['prestation_id' => $prestation->id, 'unit_id' => $unit->id]);
            PrestationUnitPrice::query()->create(['prestation_unit_id' => $prestationUnit->id, 'context' => 'unique', 'price' => $price]);
            $services[$key] = $prestationUnit;
        }

        return $services;
    }

    private function createStaff(User $admin, array $units): array
    {
        $units['pharmacy'] = Unit::query()->where('code', 'PHARM')->firstOrFail();

        $definitions = [
            'doctor' => ['dr', 'Mariam', 'TCHALLA', 'medecin', 'Médecine générale', ['consultation', 'emergency']],
            'doctor_cardiology' => ['dr', 'Kodjo', 'LAWSON', 'medecin', 'Cardiologie', ['cardiology']],
            'doctor_pediatrics' => ['dr', 'Adjo', 'KPONTON', 'medecin', 'Pédiatrie', ['hospitalization']],
            'midwife' => ['mme', 'Yawa', 'KOUASSI', 'sage_femme', 'Sage-femme', ['maternity']],
            'nurse' => ['mr', 'Mensah', 'DOSSOU', 'infirmier', 'Infirmier diplômé d’État', ['consultation', 'hospitalization']],
            'nurse_emergency' => ['mme', 'Afi', 'ASSOGBA', 'infirmier', 'Infirmière urgences', ['emergency']],
            'laboratory' => ['mr', 'Kossi', 'AGBODJAN', 'laborantin', 'Biologie médicale', ['laboratory']],
            'laboratory_2' => ['mme', 'Sika', 'AMENYI', 'laborantin', 'Biologie médicale', ['laboratory']],
            'imaging' => ['mr', 'Gabin', 'GNAKADJA', 'technicien_radio', 'Imagerie médicale', ['imaging']],
            'pharmacist' => ['dr', 'Eyram', 'SODJI', 'pharmacien', 'Pharmacien', ['pharmacy']],
            'cashier' => ['mme', 'Akou', 'ADJOVI', 'caissier', 'Caissière', ['cashier']],
            'accountant' => ['mr', 'Komlan', 'AMOUZOU', 'comptable', 'Comptabilité', ['cashier']],
            'secretary' => ['mme', 'Ablavi', 'TETE', 'secretaire', 'Accueil médical', ['records']],
            'it' => ['mr', 'Sena', 'HOUNKPATIN', 'informaticien', 'Systèmes d’information', ['records']],
        ];

        $staff = [];
        foreach ($definitions as $key => [$title, $firstName, $lastName, $roleName, $specialty, $unitKeys]) {
            $user = User::query()->create([
                'title' => $title,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => strtolower($key) . '@demo.hopital.test',
                'phone' => '92' . str_pad((string) (count($staff) + 1), 6, '0', STR_PAD_LEFT),
                'password' => Hash::make('password'),
                'specialty' => $specialty,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $user->assignRole(Role::findByName($roleName));
            $user->units()->sync(collect($unitKeys)->map(fn (string $unitKey) => $units[$unitKey]->id)->all());
            $staff[$key] = $user;
        }

        $admin->units()->syncWithoutDetaching(collect($units)->pluck('id')->all());

        return $staff;
    }

    private function createCareProfiles(array $services): void
    {
        $services['care']->prestation->careCatalogProfile()->updateOrCreate([], [
            'category' => 'Pansement',
            'default_duration_days' => 3,
            'default_frequency' => '1 fois par jour',
            'default_schedule_times' => ['08:00'],
            'default_instructions' => 'Évaluer la douleur, réaliser le pansement en technique aseptique et documenter l’aspect de la plaie.',
        ]);
    }

    private function createMedicationStock(): void
    {
        $category = MedicationCategory::query()->firstOrCreate(['name' => 'Antalgiques']);
        $form = MedicationForm::query()->firstOrCreate(['name' => 'Comprimé']);
        $route = MedicationRoute::query()->firstOrCreate(['name' => 'Voie orale']);
        $pharmacy = Unit::query()->where('code', 'PHARM')->firstOrFail();

        foreach ([
            ['Paracétamol', 'Doliprane', '500 mg', 420, 75],
            ['Amoxicilline', 'Clamoxyl', '500 mg', 180, 250],
            ['Fer + Acide folique', 'Fero-Grad', '60 mg / 400 µg', 260, 125],
        ] as [$dciName, $brandName, $dose, $quantity, $unitPrice]) {
            $dci = MedicationDci::query()->firstOrCreate(['name' => $dciName], ['medication_category_id' => $category->id]);
            $brand = MedicationBrand::query()->firstOrCreate(['name' => $brandName]);
            $medication = Medication::query()->create([
                'medication_brand_id' => $brand->id,
                'medication_dci_id' => $dci->id,
                'medication_form_id' => $form->id,
                'medication_route_id' => $route->id,
                'dose' => $dose,
                'is_active' => true,
            ]);
            PharmacyStock::query()->create([
                'medication_id' => $medication->id,
                'unit_id' => $pharmacy->id,
                'batch_number' => 'DEMO-' . $medication->id,
                'expiry_date' => now()->addYear()->toDateString(),
                'quantity_on_hand' => $quantity,
                'unit_cost' => $unitPrice * 0.65,
                'unit_price' => $unitPrice,
                'received_at' => now()->subDays(10),
            ]);
        }
    }

    private function createClinicalTemplates(array $units, array $services): void
    {
        $template = ClinicalFormTemplate::query()->create([
            'unit_id' => $units['consultation']->id,
            'name' => 'Consultation médecine générale',
            'version' => 1,
            'status' => 'published',
            'description' => 'Modèle clinique de première consultation.',
            'published_at' => now(),
        ]);
        $section = $template->sections()->create(['label' => 'Évaluation clinique', 'sort_order' => 1]);
        foreach ([
            ['motif', 'Motif de consultation', 'long_text', true],
            ['allergies', 'Allergies connues', 'long_text', false],
            ['ta', 'Tension artérielle', 'text', false],
            ['diagnostic', 'Diagnostic clinique', 'long_text', true],
        ] as $index => [$key, $label, $type, $required]) {
            $section->fields()->create(['field_key' => $key, 'label' => $label, 'field_type' => $type, 'is_required' => $required, 'sort_order' => $index + 1]);
        }

        $maternityTemplate = ClinicalFormTemplate::query()->create([
            'unit_id' => $units['maternity']->id,
            'name' => 'Consultation prénatale',
            'version' => 1,
            'status' => 'published',
            'description' => 'Suivi prénatal et évaluation obstétricale.',
            'published_at' => now(),
        ]);
        $section = $maternityTemplate->sections()->create(['label' => 'Suivi grossesse', 'sort_order' => 1]);
        foreach ([
            ['ddr', 'Date des dernières règles', 'date', true],
            ['gestite', 'Gestité', 'integer', true],
            ['parite', 'Parité', 'integer', true],
            ['mouvements', 'Mouvements fœtaux', 'boolean', false],
        ] as $index => [$key, $label, $type, $required]) {
            $section->fields()->create(['field_key' => $key, 'label' => $label, 'field_type' => $type, 'is_required' => $required, 'sort_order' => $index + 1]);
        }

        $this->createExamParameters($services['laboratory']->prestation, [
            ['hemoglobine', 'Hémoglobine', 'number', 'g/dL', 12, 16], ['hematocrite', 'Hématocrite', 'number', '%', 36, 46],
            ['hematies', 'Hématies', 'number', 'T/L', 4.0, 5.4], ['vgm', 'VGM', 'number', 'fL', 80, 100],
            ['tcmh', 'TCMH', 'number', 'pg', 27, 32], ['ccmh', 'CCMH', 'number', 'g/dL', 32, 36],
            ['leucocytes', 'Leucocytes', 'number', 'G/L', 4, 10], ['neutrophiles', 'Neutrophiles', 'number', 'G/L', 1.5, 7.5],
            ['lymphocytes', 'Lymphocytes', 'number', 'G/L', 1, 4], ['monocytes', 'Monocytes', 'number', 'G/L', 0.2, 0.8],
            ['eosinophiles', 'Éosinophiles', 'number', 'G/L', 0.04, 0.5], ['basophiles', 'Basophiles', 'number', 'G/L', 0, 0.1],
            ['plaquettes', 'Plaquettes', 'number', 'G/L', 150, 400],
        ]);
        $this->createExamParameters($services['obstetric_ultrasound']->prestation, [
            ['terme', 'Terme échographique', 'text', 'SA', null, null], ['nombre_foetus', 'Nombre de fœtus', 'number', null, null, null],
            ['activite_cardiaque', 'Activité cardiaque', 'boolean', null, null, null], ['fcf', 'Fréquence cardiaque fœtale', 'number', 'bpm', 110, 160],
            ['bip', 'Diamètre bipariétal', 'number', 'mm', null, null], ['pc', 'Périmètre crânien', 'number', 'mm', null, null],
            ['pa', 'Périmètre abdominal', 'number', 'mm', null, null], ['lf', 'Longueur fémorale', 'number', 'mm', null, null],
            ['poids_estime', 'Poids fœtal estimé', 'number', 'g', null, null], ['placenta', 'Localisation placentaire', 'select', null, null, null],
            ['liquide_amniotique', 'Liquide amniotique', 'select', null, null, null], ['presentation', 'Présentation', 'select', null, null, null],
        ], [
            'placenta' => ['antérieur', 'postérieur', 'fundique', 'bas inséré'],
            'liquide_amniotique' => ['normal', 'oligoamnios', 'hydramnios'],
            'presentation' => ['céphalique', 'siège', 'transverse'],
        ]);
    }

    private function createExamParameters(Prestation $prestation, array $definitions, array $options = []): void
    {
        foreach ($definitions as $index => [$key, $label, $type, $unit, $minimum, $maximum]) {
            ExamParameter::query()->create(['prestation_id' => $prestation->id, 'field_key' => $key, 'label' => $label, 'field_type' => $type, 'unit' => $unit, 'reference_min' => $minimum, 'reference_max' => $maximum, 'options' => $options[$key] ?? null, 'is_required' => true, 'sort_order' => $index + 1]);
        }
    }

    private function journey(Patient $patient, User $user, Unit $unit, PrestationUnit $service, string $status = 'in_progress'): array
    {
        $episode = EpisodeOfCare::query()->create(['patient_id' => $patient->id, 'status' => 'open', 'reason' => 'Parcours de démonstration', 'opened_at' => now()->subHours(2)]);
        $visit = $patient->visits()->create(['status' => $status, 'arrival_at' => now()->subHours(2), 'created_by' => $user->id, 'notes' => 'Donnée de démonstration']);
        $encounter = Encounter::query()->create(['patient_id' => $patient->id, 'episode_of_care_id' => $episode->id, 'visit_id' => $visit->id, 'type' => 'initial', 'status' => 'in_progress', 'started_at' => now()->subHours(2), 'created_by' => $user->id]);
        $visit->update(['encounter_id' => $encounter->id]);
        $order = Order::query()->create(['visit_id' => $visit->id, 'encounter_id' => $encounter->id, 'unit_id' => $unit->id, 'priority' => 'routine', 'status' => 'requested']);
        $item = OrderItem::query()->create(['order_id' => $order->id, 'encounter_id' => $encounter->id, 'prestation_unit_id' => $service->id, 'workflow_status' => 'in_progress', 'performed_by' => $user->id]);

        return [$visit, $item];
    }

    private function createConsultationJourney(Patient $patient, User $user, Unit $unit, PrestationUnit $service): void
    {
        [$visit, $item] = $this->journey($patient, $user, $unit, $service);
        $template = ClinicalFormTemplate::query()->where('unit_id', $unit->id)->where('status', 'published')->with('sections.fields')->firstOrFail();
        $consultation = Consultation::query()->create(['order_item_id' => $item->id, 'encounter_id' => $visit->encounter_id, 'clinical_form_template_id' => $template->id, 'doctor_id' => $user->id, 'chief_complaint' => 'Céphalées persistantes', 'history' => 'Évolution depuis trois jours.', 'physical_exam' => 'Patient stable.', 'diagnosis' => 'Céphalée non compliquée', 'treatment_plan' => 'Hydratation et suivi à 48 heures.']);
        $templateValues = [
            'motif' => ['value_text' => 'Céphalées persistantes depuis trois jours'],
            'allergies' => ['value_text' => 'Aucune allergie médicamenteuse connue'],
            'ta' => ['value_text' => '120/80 mmHg'],
            'diagnostic' => ['value_text' => 'Céphalée non compliquée'],
        ];
        foreach ($template->sections->flatMap->fields as $field) {
            if (isset($templateValues[$field->field_key])) {
                ClinicalFormValue::query()->create(['consultation_id' => $consultation->id, 'clinical_form_field_id' => $field->id, ...$templateValues[$field->field_key]]);
            }
        }
        $item->update(['workflow_status' => 'completed', 'performed_at' => now()->subHour()]);
        $billing = Billing::query()->create(['visit_id' => $visit->id, 'status' => 'paid', 'total_amount' => 10000, 'patient_amount' => 10000, 'paid_amount' => 10000, 'balance_due' => 0, 'created_by' => $user->id, 'issued_at' => now()->subHour()]);
        BillingItem::query()->create(['billing_id' => $billing->id, 'order_item_id' => $item->id, 'label' => 'Consultation médecine générale', 'quantity' => 1, 'unit_price' => 10000, 'gross_amount' => 10000, 'total_amount' => 10000, 'patient_amount' => 10000, 'insurance_amount' => 0, 'status' => 'paid']);
        Payment::query()->create(['visit_id' => $visit->id, 'billing_id' => $billing->id, 'amount' => 10000, 'payer_type' => 'patient', 'payment_method' => 'cash', 'paid_at' => now()->subHour(), 'recorded_by' => $user->id]);
        app(AccountingService::class)->postBilling($billing, $user);
        app(AccountingService::class)->postPayment($billing->payments()->firstOrFail(), $user);
    }

    private function createLaboratoryJourney(Patient $patient, User $user, Unit $unit, PrestationUnit $service): void
    {
        [, $item] = $this->journey($patient, $user, $unit, $service);
        $result = LaboratoryResult::query()->create(['order_item_id' => $item->id, 'validated_by' => $user->id, 'validated_at' => now()->subMinutes(20), 'conclusion' => 'Résultats sans anomalie significative.']);
        foreach ([
            ['Hémoglobine', '13.4', 'g/dL', '12.0 - 16.0'], ['Hématocrite', '40.1', '%', '36.0 - 46.0'],
            ['Hématies', '4.62', 'T/L', '4.00 - 5.40'], ['VGM', '86.8', 'fL', '80.0 - 100.0'],
            ['TCMH', '29.0', 'pg', '27.0 - 32.0'], ['CCMH', '33.4', 'g/dL', '32.0 - 36.0'],
            ['Leucocytes', '6.8', 'G/L', '4.0 - 10.0'], ['Neutrophiles', '3.9', 'G/L', '1.5 - 7.5'],
            ['Lymphocytes', '2.2', 'G/L', '1.0 - 4.0'], ['Monocytes', '0.4', 'G/L', '0.2 - 0.8'],
            ['Éosinophiles', '0.2', 'G/L', '0.04 - 0.50'], ['Basophiles', '0.05', 'G/L', '0.00 - 0.10'],
            ['Plaquettes', '278', 'G/L', '150 - 400'],
        ] as [$name, $value, $unitLabel, $range]) {
            $result->items()->create(['analyte_name' => $name, 'value' => $value, 'unit' => $unitLabel, 'normal_range' => $range, 'is_abnormal' => false]);
        }
        $item->update(['workflow_status' => 'completed', 'performed_at' => now()->subMinutes(20)]);
    }

    private function createImagingJourney(Patient $patient, User $user, Unit $unit, PrestationUnit $service): void
    {
        [, $item] = $this->journey($patient, $user, $unit, $service);
        $report = $service->prestation->name === 'Échographie obstétricale'
            ? "ÉCHOGRAPHIE OBSTÉTRICALE\nGrossesse monofoetale évolutive. Terme échographique: 24 SA + 3 jours.\nActivité cardiaque présente, fréquence cardiaque foetale: 145 bpm.\nBIP: 59 mm; PC: 220 mm; PA: 190 mm; LF: 43 mm.\nPoids foetal estimé: 680 g. Placenta postérieur non bas inséré.\nLiquide amniotique de quantité normale. Présentation céphalique.\nConclusion: biométrie concordante avec le terme, absence d'anomalie échographique décelable à ce jour."
            : 'Radiographie thoracique sans foyer pulmonaire visible.';
        ImagingReport::query()->create(['order_item_id' => $item->id, 'report' => $report, 'validated_by' => $user->id, 'validated_at' => now()->subMinutes(10)]);
        $item->update(['workflow_status' => 'completed', 'performed_at' => now()->subMinutes(10)]);
    }

    private function createCareJourney(Patient $patient, User $user, Unit $unit, PrestationUnit $service, string $status = 'started'): void
    {
        [, $item] = $this->journey($patient, $user, $unit, $service);
        $care = CareExecution::query()->create(['order_item_id' => $item->id, 'provider_id' => $user->id, 'status' => $status, 'planned_at' => now()->subHour(), 'started_at' => now()->subMinutes(30), 'completed_at' => $status === 'completed' ? now()->subMinutes(5) : null, 'details' => 'Pansement de plaie superficielle avec surveillance de la douleur.', 'dose' => '1 soin']);
        if ($care->status->value === 'completed') {
            $item->update(['workflow_status' => 'completed', 'performed_at' => $care->completed_at]);
        }
    }

    private function createHospitalizationJourney(Patient $patient, User $user, Unit $unit, PrestationUnit $service, int $roomNumber = 1): void
    {
        [$visit, $item] = $this->journey($patient, $user, $unit, $service);
        $room = HospitalRoom::query()->create(['unit_id' => $unit->id, 'code' => 'PED-' . str_pad((string) (100 + $roomNumber), 3, '0', STR_PAD_LEFT), 'name' => 'Chambre pédiatrique ' . (100 + $roomNumber), 'room_type' => 'standard', 'is_active' => true]);
        $occupiedBed = HospitalBed::query()->create(['hospital_room_id' => $room->id, 'code' => 'A', 'status' => 'occupied']);
        HospitalBed::query()->create(['hospital_room_id' => $room->id, 'code' => 'B', 'status' => 'available']);
        $hospitalization = Hospitalization::query()->create(['visit_id' => $visit->id, 'order_item_id' => $item->id, 'hospital_bed_id' => $occupiedBed->id, 'responsible_doctor_id' => $user->id, 'room' => $room->code, 'bed' => $occupiedBed->code, 'status' => 'admitted', 'admitted_at' => now()->subHour(), 'notes' => 'Surveillance pédiatrique.']);
        HospitalBedAssignment::query()->create(['hospitalization_id' => $hospitalization->id, 'hospital_bed_id' => $occupiedBed->id, 'assigned_at' => now()->subHour(), 'assigned_by' => $user->id]);
    }
}