<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModuleTypeEnum;
use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\OrderItemResource;
use App\Models\OrderItem;
use App\Services\Admin\ClinicalExecutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClinicalQueueController extends Controller
{
    public function __construct(private readonly ClinicalExecutionService $service) {}

    public function index(Request $request, string $module): JsonResponse
    {
        $this->ensurePermission($request, $this->permissionForModule($module));

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'status' => ['nullable', 'string'],
            'today' => ['nullable', 'boolean'],
        ]);

        $moduleType = ModuleTypeEnum::tryFrom($module);
        abort_unless($moduleType && $moduleType !== ModuleTypeEnum::NONE, 404);

        $paginator = $this->service->executionQueue($request->user(), $moduleType, $filters);

        return response()->json([
            'status' => true,
            'data' => OrderItemResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, string $module, OrderItem $orderItem): JsonResponse
    {
        $this->ensurePermission($request, $this->permissionForModule($module));
        $moduleType = ModuleTypeEnum::tryFrom($module);
        abort_unless($moduleType && $moduleType !== ModuleTypeEnum::NONE, 404);

        return response()->json([
            'status' => true,
            'data' => new OrderItemResource($this->service->executionItem($orderItem, $request->user(), $moduleType)),
        ]);
    }

    private function permissionForModule(string $module): string
    {
        return match ($module) {
            'consultation' => PermissionEnum::VIEW_CONSULTATIONS->value,
            'laboratory' => PermissionEnum::VIEW_LABORATORY->value,
            'imaging' => PermissionEnum::VIEW_IMAGING->value,
            'care' => PermissionEnum::VIEW_CARE->value,
            'hospitalization' => PermissionEnum::VIEW_HOSPITALIZATIONS->value,
            default => PermissionEnum::VIEW_VISITS->value,
        };
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}