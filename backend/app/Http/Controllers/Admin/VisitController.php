<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Enums\VisitStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdmissionOpenVisitRequest;
use App\Http\Requests\Admin\VisitUpdateRequest;
use App\Http\Resources\Admin\PatientResource;
use App\Http\Resources\Admin\VisitResource;
use App\Models\Visit;
use App\Services\Admin\VisitService;
use App\Services\Admin\UnitAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Patient;

class VisitController extends Controller
{
    public function __construct(
        private readonly VisitService $visitService,
        private readonly UnitAccessService $unitAccess,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:waiting,in_progress,completed,cancelled'],
            'date' => ['nullable', 'in:today'],
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);

        $result = $this->visitService->paginate($filters, $request->user());
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Visites récupérées avec succès',
            'data' => VisitResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function store(AdmissionOpenVisitRequest $request): JsonResponse
    {
        $visit = $this->visitService->create($request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Visite ouverte avec succès',
            'data' => new VisitResource($visit),
        ], 201);
    }

    public function context(Patient $patient): JsonResponse
    {
        $data = $this->visitService->patientContext($patient->id);

        return response()->json([
            'status' => true,
            'message' => 'Contexte patient récupéré avec succès',
            'data' => [
                'patient' => new PatientResource($data['patient']),
                'active_visit' => $data['active_visit'] ? new VisitResource($data['active_visit']) : null,
                'open_episodes' => $data['open_episodes'],
            ],
        ]);
    }

    public function show(Request $request, Visit $visit): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        $data = $this->visitService->find($visit->id);

        return response()->json([
            'status' => true,
            'message' => 'Visite récupérée avec succès',
            'data' => new VisitResource($data),
        ]);
    }

    public function update(VisitUpdateRequest $request, Visit $visit): JsonResponse
    {
        $this->ensureVisitAccess($request, $visit);
        $updated = $this->visitService->update($visit, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Visite mise à jour avec succès',
            'data' => new VisitResource($updated),
        ]);
    }

    public function close(Request $request, Visit $visit): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::COMPLETE_VISITS->value);
        $this->ensureVisitAccess($request, $visit);

        $closed = $this->visitService->close($visit);

        return response()->json([
            'status' => true,
            'message' => 'Visite clôturée avec succès',
            'data' => new VisitResource($closed),
        ]);
    }

    public function closeClinical(Request $request, Visit $visit): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::COMPLETE_VISITS->value);
        $this->ensureVisitAccess($request, $visit);

        return response()->json(['status' => true, 'data' => new VisitResource($this->visitService->closeClinical($visit))]);
    }

    public function closeFinancial(Request $request, Visit $visit): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::RECORD_PAYMENTS->value);
        $this->ensureVisitAccess($request, $visit);

        return response()->json(['status' => true, 'data' => new VisitResource($this->visitService->closeFinancial($visit))]);
    }

    public function cancel(Request $request, Visit $visit): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_VISITS->value);
        $this->ensureVisitAccess($request, $visit);

        $cancelled = $this->visitService->update($visit, [
            'status' => VisitStatusEnum::CANCELLED->value,
            'closed_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Visite annulée avec succès',
            'data' => new VisitResource($cancelled),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }

    private function ensureVisitAccess(Request $request, Visit $visit): void
    {
        abort_unless($request->user() && $this->unitAccess->canAccessVisit($request->user(), $visit), 403);
    }
}
