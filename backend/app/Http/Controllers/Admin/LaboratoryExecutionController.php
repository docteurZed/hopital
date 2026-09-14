<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LaboratoryResultUpsertRequest;
use App\Http\Requests\Admin\LaboratorySpecimenStoreRequest;
use App\Http\Requests\Admin\LaboratorySpecimenStatusUpdateRequest;
use App\Http\Resources\Admin\LaboratoryResultResource;
use App\Http\Resources\Admin\LaboratorySpecimenResource;
use App\Models\OrderItem;
use App\Models\LaboratorySpecimen;
use App\Models\Visit;
use App\Services\Admin\ClinicalExecutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaboratoryExecutionController extends Controller
{
    public function __construct(private readonly ClinicalExecutionService $service) {}

    public function specimens(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_LABORATORY->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'status' => ['nullable', 'string'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);

        $paginator = $this->service->listLaboratorySpecimens($filters, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Specimens recuperes avec succes',
            'data' => LaboratorySpecimenResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function storeSpecimen(LaboratorySpecimenStoreRequest $request): JsonResponse
    {
        $visit = Visit::query()->findOrFail((int) $request->validated('visit_id'));

        $specimen = $this->service->createLaboratorySpecimen($visit, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Specimen enregistre avec succes',
            'data' => new LaboratorySpecimenResource($specimen),
        ], 201);
    }

    public function updateSpecimenStatus(LaboratorySpecimenStatusUpdateRequest $request, LaboratorySpecimen $specimen): JsonResponse
    {
        $specimen = $this->service->updateLaboratorySpecimenStatus($specimen, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Statut du prélèvement mis à jour',
            'data' => new LaboratorySpecimenResource($specimen),
        ]);
    }

    public function results(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_LABORATORY->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'status' => ['nullable', 'string', 'in:pending,validated'],
            'search' => ['nullable', 'string', 'max:255'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);

        $paginator = $this->service->listLaboratoryResults($filters, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Resultats recuperes avec succes',
            'data' => LaboratoryResultResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function pendingResults(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_LABORATORY->value);
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);
        $paginator = $this->service->laboratoryAnalysisQueue($request->user(), $filters);
        return response()->json(['status' => true, 'data' => \App\Http\Resources\Admin\OrderItemResource::collection($paginator->items()), 'meta' => ['current_page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(), 'per_page' => $paginator->perPage(), 'total' => $paginator->total()]]);
    }

    public function resultTemplate(Request $request, OrderItem $orderItem): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_LABORATORY->value);
        return response()->json(['status' => true, 'data' => $this->service->laboratoryResultTemplate($orderItem, $request->user())]);
    }

    public function upsertResult(LaboratoryResultUpsertRequest $request, OrderItem $orderItem): JsonResponse
    {
        $result = $this->service->upsertLaboratoryResult($orderItem, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Resultat laboratoire enregistre avec succes',
            'data' => new LaboratoryResultResource($result),
        ]);
    }

    public function validateResult(Request $request, OrderItem $orderItem): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VALIDATE_LABORATORY_RESULTS->value);

        $result = $this->service->validateLaboratoryResult($orderItem, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Resultat laboratoire valide avec succes',
            'data' => new LaboratoryResultResource($result),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
