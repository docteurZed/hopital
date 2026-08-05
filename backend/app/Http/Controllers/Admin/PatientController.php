<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PatientRequest;
use App\Http\Resources\Admin\PatientResource;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Admin\PatientService;

class PatientController extends Controller
{
    public function __construct(protected PatientService $patientService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->patientService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Patients récupérés avec succès',
            'data' => PatientResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function show(Patient $patient): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_PATIENTS->value);

        $patient->loadMissing('insurances');

        return response()->json([
            'status' => true,
            'message' => 'Patient récupéré avec succès',
            'data' => new PatientResource($patient),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:255'],
        ]);

        $patients = $this->patientService->search($validated['q']);

        return response()->json([
            'status' => true,
            'message' => 'Patients trouvés avec succès',
            'data' => PatientResource::collection($patients),
        ]);
    }

    public function store(PatientRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_PATIENTS->value);

        $patient = $this->patientService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Patient créé avec succès',
            'data' => new PatientResource($patient),
        ], 201);
    }

    public function update(PatientRequest $request, Patient $patient): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_PATIENTS->value);

        $updatedPatient = $this->patientService->update($request->validated(), $patient);

        return response()->json([
            'status' => true,
            'message' => 'Patient mis à jour avec succès',
            'data' => new PatientResource($updatedPatient),
        ]);
    }

    public function destroy(Patient $patient): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_PATIENTS->value);

        $this->patientService->delete($patient);

        return response()->json([
            'status' => true,
            'message' => 'Patient supprimé avec succès',
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
