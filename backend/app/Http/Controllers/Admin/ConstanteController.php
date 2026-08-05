<?php

namespace App\Http\Controllers\Admin;
use App\Models\Constante;
use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ConstanteResource;
use App\Http\Requests\Admin\ConstanteRequest;
use App\Services\Admin\ConstanteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConstanteController extends Controller
{
    public function __construct(protected ConstanteService $constanteService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_CONSTANTES->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->constanteService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Constantes récupérées avec succès',
            'data' => ConstanteResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function getActiveConstantes(): JsonResponse
    {
        // $this->ensurePermission($request, PermissionEnum::VIEW_CONSTANTES->value);

        $constantes = $this->constanteService->getActiveConstantes();

        return response()->json([
            'status' => true,
            'message' => 'Constantes actives récupérées avec succès',
            'data' => ConstanteResource::collection($constantes),
        ]);
    }

    public function show(Constante $constante): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_CONSTANTES->value);

        return response()->json([
            'status' => true,
            'message' => 'Constante récupérée avec succès',
            'data' => new ConstanteResource($constante),
        ]);
    }

    public function store(ConstanteRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_CONSTANTES->value);

        $constante = $this->constanteService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Constante créée avec succès',
            'data' => new ConstanteResource($constante),
        ], 201);
    }

    public function update(ConstanteRequest $request, Constante $constante): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_CONSTANTES->value);

        $updatedConstante = $this->constanteService->update($request->validated(), $constante);

        return response()->json([
            'status' => true,
            'message' => 'Constante mise à jour avec succès',
            'data' => new ConstanteResource($updatedConstante),
        ]);
    }

    public function destroy(Constante $constante): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_CONSTANTES->value);

        $this->constanteService->delete($constante);

        return response()->json([
            'status' => true,
            'message' => 'Constante supprimée avec succès',
        ]);
    }

    public function toggleStatus(Request $request, Constante $constante): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_CONSTANTES->value);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updatedConstante = $this->constanteService->toggleStatus($constante, $validated['is_active']);

        return response()->json([
            'status' => true,
            'message' => 'Statut constante mis à jour avec succès',
            'data' => new ConstanteResource($updatedConstante),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
