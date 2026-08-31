<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MedicationRouteRequest;
use App\Http\Resources\Admin\MedicationRouteResource;
use App\Models\MedicationRoute;
use App\Services\Admin\MedicationRouteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicationRouteController extends Controller
{
    public function __construct(
        protected MedicationRouteService $medicationRouteService
        ) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_MEDICATION_ROUTES->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->medicationRouteService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Routees de médicaments récupérées avec succès',
            'data' => MedicationRouteResource::collection($paginator->items()),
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

        $medicationRoutes = $this->medicationRouteService->getAll();

        return response()->json([
            'status' => true,
            'message' => 'Voies d\'administration de médicaments récupérées avec succès',
            'data' => MedicationRouteResource::collection($medicationRoutes),
        ]);
    }

    public function show(MedicationRoute $medicationRoute): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_MEDICATION_ROUTES->value);

        return response()->json([
            'status' => true,
            'message' => 'Voie d\'administration de médicament récupérée avec succès',
            'data' => new MedicationRouteResource($medicationRoute),
        ]);
    }

    public function store(MedicationRouteRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_MEDICATION_ROUTES->value);

        $medicationRoute = $this->medicationRouteService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Voie d\'administration de médicament créée avec succès',
            'data' => new MedicationRouteResource($medicationRoute),
        ], 201);
    }

    public function update(MedicationRouteRequest $request, MedicationRoute $medicationRoute): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_MEDICATION_ROUTES->value);

        $updatedMedicationRoute = $this->medicationRouteService->update($request->validated(), $medicationRoute);

        return response()->json([
            'status' => true,
            'message' => 'Voie d\'administration de médicament mise à jour avec succès',
            'data' => new MedicationRouteResource($updatedMedicationRoute),
        ]);
    }

    public function destroy(MedicationRoute $medicationRoute): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_MEDICATION_ROUTES->value);

        $this->medicationRouteService->delete($medicationRoute);

        return response()->json([
            'status' => true,
            'message' => 'Voie d\'administration de médicament supprimée avec succès',
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
