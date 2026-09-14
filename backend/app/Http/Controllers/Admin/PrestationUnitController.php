<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PrestationUnitRequest;
use App\Http\Resources\Admin\PrestationUnitResource;
use App\Models\PrestationUnit;
use App\Services\Admin\PrestationUnitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrestationUnitController extends Controller
{
    public function __construct(protected PrestationUnitService $prestationService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PRESTATIONS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'module_type' => ['nullable', 'string', 'max:50'],
            'priced_only' => ['nullable', Rule::in([0, 1, '0', '1', true, false, 'true', 'false'])],
        ]);
        $filters['priced_only'] = filter_var($filters['priced_only'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $result = $this->prestationService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Prestations récupérées avec succès',
            'data' => PrestationUnitResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function show(PrestationUnit $prestationUnit): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_PRESTATIONS->value);

        return response()->json([
            'status' => true,
            'message' => 'Prestation récupérée avec succès',
            'data' => new PrestationUnitResource($prestationUnit->load(['unit', 'prestation', 'prices.insurance'])),
        ]);
    }

    public function updateValidity(PrestationUnitRequest $request, PrestationUnit $prestationUnit): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_PRESTATIONS->value);

        $updated = $this->prestationService->updateValidity($prestationUnit, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Validité mise à jour avec succès',
            'data' => new PrestationUnitResource($updated),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, "Vous n'êtes pas autorisé à effectuer cette action.");
        }
    }
}
