<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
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
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'status' => ['nullable', 'string'],
        ]);

        $paginator = $this->service->listCareExecutions($filters);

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
        $care = $this->service->planCareExecution($orderItem, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Planification de soin enregistree avec succes',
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
