<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Enums\PermissionEnum;
use App\Http\Requests\Admin\MedicationCategoryRequest;
use App\Http\Resources\Admin\MedicationCategoryResource;
use App\Models\MedicationCategory;
use App\Services\Admin\MedicationCategoryService;

class MedicationCategoryController extends Controller
{
    public function __construct(
        protected MedicationCategoryService $medicationCategoryService
        ) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_MEDICATION_CATEGORIES->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->medicationCategoryService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Catégories de médicaments récupérées avec succès',
            'data' => MedicationCategoryResource::collection($paginator->items()),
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

        $medicationCategories = $this->medicationCategoryService->getAll();

        return response()->json([
            'status' => true,
            'message' => 'Catégories de médicaments récupérées avec succès',
            'data' => MedicationCategoryResource::collection($medicationCategories),
        ]);
    }

    public function show(MedicationCategory $medicationCategory): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_MEDICATION_CATEGORIES->value);

        return response()->json([
            'status' => true,
            'message' => 'Catégorie de médicament récupérée avec succès',
            'data' => new MedicationCategoryResource($medicationCategory),
        ]);
    }

    public function store(MedicationCategoryRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_MEDICATION_CATEGORIES->value);

        $medicationCategory = $this->medicationCategoryService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Catégorie de médicament créée avec succès',
            'data' => new MedicationCategoryResource($medicationCategory),
        ], 201);
    }

    public function update(MedicationCategoryRequest $request, MedicationCategory $medicationCategory): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_MEDICATION_CATEGORIES->value);

        $updatedMedicationCategory = $this->medicationCategoryService->update($request->validated(), $medicationCategory);

        return response()->json([
            'status' => true,
            'message' => 'Catégorie de médicament mise à jour avec succès',
            'data' => new MedicationCategoryResource($updatedMedicationCategory),
        ]);
    }

    public function destroy(MedicationCategory $medicationCategory): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_MEDICATION_CATEGORIES->value);

        $this->medicationCategoryService->delete($medicationCategory);

        return response()->json([
            'status' => true,
            'message' => 'Catégorie de médicament supprimée avec succès',
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
