<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CareExecutionCancelRequest;
use App\Http\Requests\Admin\CareExecutionCompleteRequest;
use App\Http\Requests\Admin\CareExecutionPlanRequest;
use App\Http\Resources\Admin\CareExecutionResource;
use App\Models\OrderItem;
use App\Services\Admin\ClinicalExecutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CareExecutionController extends Controller
{
    public function __construct(private readonly ClinicalExecutionService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_CARE->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'status' => ['nullable', 'string'],
            'has_incident' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:255'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);

        $paginator = $this->service->listCareExecutions($filters, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Executions de soins recuperees avec succes',
            'data' => CareExecutionResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function upsert(CareExecutionPlanRequest $request, OrderItem $orderItem): JsonResponse
    {
        $care = $this->service->planCareExecution($orderItem, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Planification de soin enregistree avec succes',
            'data' => new CareExecutionResource($care),
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_CARE->value);

        $filters = $request->validate([
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'has_incident' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:255'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);

        return response()->json([
            'status' => true,
            'data' => $this->service->careExecutionStats($filters, $request->user()),
        ]);
    }

    public function start(Request $request, OrderItem $orderItem): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::CREATE_CARE->value);

        $care = $this->service->startCareExecution($orderItem, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Soin démarré avec succès',
            'data' => new CareExecutionResource($care),
        ]);
    }

    public function complete(CareExecutionCompleteRequest $request, OrderItem $orderItem): JsonResponse
    {
        $care = $this->service->completeCareExecution($orderItem, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Soin terminé avec succès',
            'data' => new CareExecutionResource($care),
        ]);
    }

    public function cancel(CareExecutionCancelRequest $request, OrderItem $orderItem): JsonResponse
    {
        $care = $this->service->cancelCareExecution($orderItem, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Soin annulé avec succès',
            'data' => new CareExecutionResource($care),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
