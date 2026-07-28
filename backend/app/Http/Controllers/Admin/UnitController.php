<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UnitRequest;
use App\Http\Resources\Admin\UnitResource;
use App\Models\Unit;
use App\Services\Admin\UnitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function __construct(protected UnitService $unitService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_UNITS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->unitService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Unités récupérées avec succès',
            'data' => UnitResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function getActiveUnits(): JsonResponse
    {
        // $this->ensurePermission($request, PermissionEnum::VIEW_UNITS->value);

        $units = $this->unitService->getActiveUnits();

        return response()->json([
            'status' => true,
            'message' => 'Unités actives récupérées avec succès',
            'data' => UnitResource::collection($units),
        ]);
    }

    public function show(Unit $unit): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_UNITS->value);

        return response()->json([
            'status' => true,
            'message' => 'Unité récupérée avec succès',
            'data' => new UnitResource($this->unitService->find($unit->id)),
        ]);
    }

    public function store(UnitRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_UNITS->value);

        $unit = $this->unitService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Unité créée avec succès',
            'data' => new UnitResource($unit),
        ], 201);
    }

    public function update(UnitRequest $request, Unit $unit): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_UNITS->value);

        $updatedUnit = $this->unitService->update($request->validated(), $unit);

        return response()->json([
            'status' => true,
            'message' => 'Unité mise à jour avec succès',
            'data' => new UnitResource($updatedUnit),
        ]);
    }

    public function destroy(Unit $unit): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_UNITS->value);

        $this->unitService->delete($unit);

        return response()->json([
            'status' => true,
            'message' => 'Unité supprimée avec succès',
        ]);
    }

    public function toggleStatus(Request $request, Unit $unit): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_UNITS->value);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updatedUnit = $this->unitService->toggleStatus($unit, $validated['is_active']);

        return response()->json([
            'status' => true,
            'message' => 'Statut unité mis à jour avec succès',
            'data' => new UnitResource($updatedUnit),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
