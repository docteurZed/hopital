<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MedicationResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Admin\MedicationRequest;
use App\Enums\PermissionEnum;
use App\Models\Medication;
use App\Services\Admin\MedicationService;

class MedicationController extends Controller
{
    public function __construct(protected MedicationService $medicationService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_MEDICATIONS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->medicationService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Médicaments récupérés avec succès',
            'data' => MedicationResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function getActiveMedications(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $paginator = $this->medicationService->paginateActive($filters);

        return response()->json([
            'status' => true,
            'message' => 'Médicaments actifs récupérés avec succès',
            'data' => MedicationResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Medication $medication): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_MEDICATIONS->value);

        $medication = $this->medicationService->find($medication->id);

        return response()->json([
            'status' => true,
            'message' => 'Médicament récupéré avec succès',
            'data' => new MedicationResource($medication),
        ]);
    }

    public function store(MedicationRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_MEDICATIONS->value);

        $medication = $this->medicationService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Médicament créé avec succès',
            'data' => new MedicationResource($medication),
        ], 201);
    }

    public function update(MedicationRequest $request, Medication $medication): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_MEDICATIONS->value);

        $updatedMedication = $this->medicationService->update($request->validated(), $medication);

        return response()->json([
            'status' => true,
            'message' => 'Médicament mis à jour avec succès',
            'data' => new MedicationResource($updatedMedication),
        ]);
    }

    public function destroy(Medication $medication): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_MEDICATIONS->value);

        $this->medicationService->delete($medication);

        return response()->json([
            'status' => true,
            'message' => 'Médicament supprimé avec succès',
        ]);
    }

    public function toggleStatus(Request $request, Medication $medication): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_MEDICATIONS->value);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updatedMedication = $this->medicationService->toggleStatus($medication, $validated['is_active']);

        return response()->json([
            'status' => true,
            'message' => 'Statut médicament mis à jour avec succès',
            'data' => new MedicationResource($updatedMedication),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
