<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MedicationDciRequest;
use App\Http\Resources\Admin\MedicationDciResource;
use App\Models\MedicationDci;
use App\Services\Admin\MedicationDciService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicationDciController extends Controller
{
    public function __construct(
        protected MedicationDciService $medicationDciService
        ) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_MEDICATION_DCIS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->medicationDciService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'DCIs de médicaments récupérés avec succès',
            'data' => MedicationDciResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function show(MedicationDci $medicationDci): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_MEDICATION_DCIS->value);

        return response()->json([
            'status' => true,
            'message' => 'DCI de médicament récupéré avec succès',
            'data' => new MedicationDciResource($medicationDci),
        ]);
    }

    public function getAll(): JsonResponse
    {
        // $this->ensurePermission($request, PermissionEnum::VIEW_PRESTATIONS->value);

        $medicationDcis = $this->medicationDciService->getAll();

        return response()->json([
            'status' => true,
            'message' => 'DCIs de médicaments récupérés avec succès',
            'data' => MedicationDciResource::collection($medicationDcis),
        ]);
    }

    public function store(MedicationDciRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_MEDICATION_DCIS->value);

        $medicationDci = $this->medicationDciService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'DCI de médicament créé avec succès',
            'data' => new MedicationDciResource($medicationDci),
        ], 201);
    }

    public function update(MedicationDciRequest $request, MedicationDci $medicationDci): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_MEDICATION_DCIS->value);

        $updatedMedicationDci = $this->medicationDciService->update($request->validated(), $medicationDci);

        return response()->json([
            'status' => true,
            'message' => 'DCI de médicament mis à jour avec succès',
            'data' => new MedicationDciResource($updatedMedicationDci),
        ]);
    }

    public function destroy(MedicationDci $medicationDci): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_MEDICATION_DCIS->value);

        $this->medicationDciService->delete($medicationDci);

        return response()->json([
            'status' => true,
            'message' => 'DCI de médicament supprimé avec succès',
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
