<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MedicalInfoResource;
use App\Http\Requests\Admin\MedicalInfoRequest;
use App\Enums\PermissionEnum;
use App\Models\MedicalInfo;
use App\Services\Admin\MedicalInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicalInfoController extends Controller
{
    public function __construct(protected MedicalInfoService $medicalInfoService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_MEDICAL_INFOS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->medicalInfoService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Informations médicales récupérées avec succès',
            'data' => MedicalInfoResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function getActiveMedicalInfos(): JsonResponse
    {
        // $this->ensurePermission($request, PermissionEnum::VIEW_MEDICAL_INFOS->value);

        $medicalInfos = $this->medicalInfoService->getActiveMedicalInfos();

        return response()->json([
            'status' => true,
            'message' => 'Informations médicales actives récupérées avec succès',
            'data' => MedicalInfoResource::collection($medicalInfos),
        ]);
    }

    public function show(MedicalInfo $medicalInfo): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_MEDICAL_INFOS->value);

        return response()->json([
            'status' => true,
            'message' => 'Information médicale récupérée avec succès',
            'data' => new MedicalInfoResource($medicalInfo),
        ]);
    }

    public function store(MedicalInfoRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_MEDICAL_INFOS->value);

        $medicalInfo = $this->medicalInfoService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Information médicale créée avec succès',
            'data' => new MedicalInfoResource($medicalInfo),
        ], 201);
    }

    public function update(MedicalInfoRequest $request, MedicalInfo $medicalInfo): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_MEDICAL_INFOS->value);

        $updatedMedicalInfo = $this->medicalInfoService->update($request->validated(), $medicalInfo);

        return response()->json([
            'status' => true,
            'message' => 'Information médicale mise à jour avec succès',
            'data' => new MedicalInfoResource($updatedMedicalInfo),
        ]);
    }

    public function destroy(MedicalInfo $medicalInfo): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_MEDICAL_INFOS->value);

        $this->medicalInfoService->delete($medicalInfo);

        return response()->json([
            'status' => true,
            'message' => 'Information médicale supprimée avec succès',
        ]);
    }

    public function toggleStatus(Request $request, MedicalInfo $medicalInfo): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_MEDICAL_INFOS->value);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updatedMedicalInfo = $this->medicalInfoService->toggleStatus($medicalInfo, $validated['is_active']);

        return response()->json([
            'status' => true,
            'message' => 'Statut de l\'information médicale mis à jour avec succès',
            'data' => new MedicalInfoResource($updatedMedicalInfo),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
