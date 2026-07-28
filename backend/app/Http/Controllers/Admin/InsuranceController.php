<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InsuranceRequest;
use App\Http\Resources\Admin\InsuranceResource;
use App\Models\Insurance;
use App\Services\Admin\InsuranceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InsuranceController extends Controller
{
    public function __construct(protected InsuranceService $insuranceService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_INSURANCES->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->insuranceService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Assurances récupérées avec succès',
            'data' => InsuranceResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function getActiveInsurances(): JsonResponse
    {
        // $this->ensurePermission($request, PermissionEnum::VIEW_INSURANCES->value);

        $insurances = $this->insuranceService->getActiveInsurances();

        return response()->json([
            'status' => true,
            'message' => 'Assurances actives récupérées avec succès',
            'data' => InsuranceResource::collection($insurances),
        ]);
    }

    public function show(Insurance $insurance): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_INSURANCES->value);

        return response()->json([
            'status' => true,
            'message' => 'Assurance récupérée avec succès',
            'data' => new InsuranceResource($insurance),
        ]);
    }

    public function store(InsuranceRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_INSURANCES->value);

        $insurance = $this->insuranceService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Assurance créée avec succès',
            'data' => new InsuranceResource($insurance),
        ], 201);
    }

    public function update(InsuranceRequest $request, Insurance $insurance): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_INSURANCES->value);

        $updatedInsurance = $this->insuranceService->update($request->validated(), $insurance);

        return response()->json([
            'status' => true,
            'message' => 'Assurance mise à jour avec succès',
            'data' => new InsuranceResource($updatedInsurance),
        ]);
    }

    public function destroy(Insurance $insurance): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_INSURANCES->value);

        $this->insuranceService->delete($insurance);

        return response()->json([
            'status' => true,
            'message' => 'Assurance supprimée avec succès',
        ]);
    }

    public function toggleStatus(Request $request, Insurance $insurance): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_INSURANCES->value);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updatedInsurance = $this->insuranceService->toggleStatus($insurance, $validated['is_active']);

        return response()->json([
            'status' => true,
            'message' => 'Statut assurance mis à jour avec succès',
            'data' => new InsuranceResource($updatedInsurance),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
