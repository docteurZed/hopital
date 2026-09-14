<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ConsultationResourceV2;
use App\Http\Resources\Admin\ImagingReportResource;
use App\Http\Resources\Admin\LaboratoryResultResource;
use App\Http\Resources\Admin\PrescriptionResourceV2;
use App\Models\Patient;
use App\Services\Admin\PatientDossierService;
use App\Services\Admin\UnitAccessService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientDossierController extends Controller
{
    public function __construct(
        private readonly PatientDossierService $service,
        private readonly UnitAccessService $unitAccess,
    ) {}

    public function summary(Request $request, Patient $patient): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);
        $this->ensureCareAccess($request, $patient);

        return response()->json([
            'status' => true,
            'data' => $this->service->summary($patient),
        ]);
    }

    public function consultations(Request $request, Patient $patient): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);
        $this->ensureCareAccess($request, $patient);

        $filters = $this->paginationFilters($request);
        $paginator = $this->service->consultations($patient, $filters);

        // ConsultationResourceV2 attend un tableau de flags d'anomalie en 2e argument :
        // ::collection() ne peut pas etre utilise ici (mapInto() y passerait la cle du tableau).
        return $this->paginatedResponse($paginator, fn ($items) => collect($items)->map(fn ($item) => new ConsultationResourceV2($item))->all());
    }

    public function prescriptions(Request $request, Patient $patient): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);
        $this->ensureCareAccess($request, $patient);

        $filters = $this->paginationFilters($request);
        $paginator = $this->service->prescriptions($patient, $filters);

        return $this->paginatedResponse($paginator, fn ($items) => PrescriptionResourceV2::collection($items));
    }

    public function laboratoryResults(Request $request, Patient $patient): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);
        $this->ensureCareAccess($request, $patient);

        $filters = $this->paginationFilters($request);
        $paginator = $this->service->laboratoryResults($patient, $filters);

        return $this->paginatedResponse($paginator, fn ($items) => LaboratoryResultResource::collection($items));
    }

    public function imagingReports(Request $request, Patient $patient): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);

        $filters = $this->paginationFilters($request);
        $paginator = $this->service->imagingReports($patient, $filters);

        return $this->paginatedResponse($paginator, fn ($items) => ImagingReportResource::collection($items));
    }

    private function paginationFilters(Request $request): array
    {
        return $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);
    }

    private function paginatedResponse(LengthAwarePaginator $paginator, \Closure $mapItems): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => $mapItems($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }

    private function ensureCareAccess(Request $request, Patient $patient): void
    {
        abort_unless($request->user() && $this->unitAccess->canAccessPatientCare($request->user(), $patient), 403);
    }
}
