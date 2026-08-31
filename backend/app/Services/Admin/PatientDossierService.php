<?php

namespace App\Services\Admin;

use App\Models\Consultation;
use App\Models\ImagingReport;
use App\Models\LaboratoryResult;
use App\Models\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatientDossierService
{
    public function summary(Patient $patient): array
    {
        return [
            'visits_count' => $patient->visits()->count(),
            'consultations_count' => Consultation::query()
                ->whereHas('orderItem.order.visit', fn ($q) => $q->where('patient_id', $patient->id))
                ->count(),
            'prescriptions_count' => $patient->prescriptions()->count(),
            'laboratory_results_count' => LaboratoryResult::query()
                ->whereHas('orderItem.order.visit', fn ($q) => $q->where('patient_id', $patient->id))
                ->count(),
        ];
    }

    public function consultations(Patient $patient, array $filters = []): LengthAwarePaginator
    {
        $query = Consultation::query()
            ->whereHas('orderItem.order.visit', fn ($q) => $q->where('patient_id', $patient->id))
            ->with(['doctor', 'orderItem.order.visit'])
            ->latest();

        return $query->paginate((int) ($filters['per_page'] ?? 10), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function prescriptions(Patient $patient, array $filters = []): LengthAwarePaginator
    {
        $query = $patient->prescriptions()
            ->with(['items.medication.brand', 'items.medication.dci', 'prescriber', 'order'])
            ->latest();

        return $query->paginate((int) ($filters['per_page'] ?? 10), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function laboratoryResults(Patient $patient, array $filters = []): LengthAwarePaginator
    {
        $query = LaboratoryResult::query()
            ->whereHas('orderItem.order.visit', fn ($q) => $q->where('patient_id', $patient->id))
            ->with(['items', 'orderItem.prestationUnit.prestation', 'orderItem.order.visit', 'validator'])
            ->latest();

        return $query->paginate((int) ($filters['per_page'] ?? 10), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function imagingReports(Patient $patient, array $filters = []): LengthAwarePaginator
    {
        $query = ImagingReport::query()
            ->whereHas('orderItem.order.visit', fn ($q) => $q->where('patient_id', $patient->id))
            ->with(['orderItem.prestationUnit.prestation', 'orderItem.order.visit', 'validator'])
            ->latest();

        return $query->paginate((int) ($filters['per_page'] ?? 10), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }
}
