<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MedicationFormRequest;
use App\Http\Resources\Admin\MedicationFormResource;
use App\Models\MedicationForm;
use App\Services\Admin\MedicationFormService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicationFormController extends Controller
{
    public function __construct(
        protected MedicationFormService $medicationFormService
        ) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_MEDICATION_FORMS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->medicationFormService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Formes de médicaments récupérées avec succès',
            'data' => MedicationFormResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function getAll(): JsonResponse
    {
        // $this->ensurePermission($request, PermissionEnum::VIEW_PRESTATIONS->value);

        $medicationForms = $this->medicationFormService->getAll();

        return response()->json([
            'status' => true,
            'message' => 'Formes de médicaments récupérées avec succès',
            'data' => MedicationFormResource::collection($medicationForms),
        ]);
    }

    public function show(MedicationForm $medicationForm): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_MEDICATION_FORMS->value);

        return response()->json([
            'status' => true,
            'message' => 'Forme de médicament récupérée avec succès',
            'data' => new MedicationFormResource($medicationForm),
        ]);
    }

    public function store(MedicationFormRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_MEDICATION_FORMS->value);

        $medicationForm = $this->medicationFormService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Forme de médicament créée avec succès',
            'data' => new MedicationFormResource($medicationForm),
        ], 201);
    }

    public function update(MedicationFormRequest $request, MedicationForm $medicationForm): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_MEDICATION_FORMS->value);

        $updatedMedicationForm = $this->medicationFormService->update($request->validated(), $medicationForm);

        return response()->json([
            'status' => true,
            'message' => 'Forme de médicament mise à jour avec succès',
            'data' => new MedicationFormResource($updatedMedicationForm),
        ]);
    }

    public function destroy(MedicationForm $medicationForm): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_MEDICATION_FORMS->value);

        $this->medicationFormService->delete($medicationForm);

        return response()->json([
            'status' => true,
            'message' => 'Forme de médicament supprimée avec succès',
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
