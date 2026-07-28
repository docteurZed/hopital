<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PrestationRequest;
use App\Http\Resources\Admin\PrestationResource;
use App\Models\Prestation;
use App\Services\Admin\PrestationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrestationController extends Controller
{
    public function __construct(protected PrestationService $prestationService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PRESTATIONS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->prestationService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Prestations récupérées avec succès',
            'data' => PrestationResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function getActivePrestations(): JsonResponse
    {
        // $this->ensurePermission($request, PermissionEnum::VIEW_PRESTATIONS->value);

        $prestations = $this->prestationService->getActivePrestations();

        return response()->json([
            'status' => true,
            'message' => 'Prestations actives récupérées avec succès',
            'data' => PrestationResource::collection($prestations),
        ]);
    }

    public function show(Prestation $prestation): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_PRESTATIONS->value);

        return response()->json([
            'status' => true,
            'message' => 'Prestation récupérée avec succès',
            'data' => new PrestationResource($prestation->load('units')),
        ]);
    }

    public function store(PrestationRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_PRESTATIONS->value);

        $prestation = $this->prestationService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Prestation créée avec succès',
            'data' => new PrestationResource($prestation),
        ], 201);
    }

    public function update(PrestationRequest $request, Prestation $prestation): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_PRESTATIONS->value);

        $updatedPrestation = $this->prestationService->update($request->validated(), $prestation);

        return response()->json([
            'status' => true,
            'message' => 'Prestation mise à jour avec succès',
            'data' => new PrestationResource($updatedPrestation),
        ]);
    }

    public function destroy(Prestation $prestation): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_PRESTATIONS->value);

        $this->prestationService->delete($prestation);

        return response()->json([
            'status' => true,
            'message' => 'Prestation supprimée avec succès',
        ]);
    }

    public function toggleStatus(Request $request, Prestation $prestation): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_PRESTATIONS->value);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updatedPrestation = $this->prestationService->toggleStatus($prestation, $validated['is_active']);

        return response()->json([
            'status' => true,
            'message' => 'Statut prestation mis à jour avec succès',
            'data' => new PrestationResource($updatedPrestation),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
