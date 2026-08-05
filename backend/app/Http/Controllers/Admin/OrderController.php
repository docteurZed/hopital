<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStoreRequest;
use App\Http\Requests\Admin\OrderUpdateRequest;
use App\Http\Resources\Admin\OrderResource;
use App\Models\Order;
use App\Services\Admin\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly OrderWorkflowService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'destination_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'status' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
        ]);

        $paginator = $this->orderService->paginate($filters);

        return response()->json([
            'status' => true,
            'message' => 'Ordres récupérés avec succès',
            'data' => OrderResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(OrderStoreRequest $request): JsonResponse
    {
        $order = $this->orderService->create($request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Ordre créé avec succès',
            'data' => new OrderResource($order),
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        $data = $this->orderService->find($order->id);

        return response()->json([
            'status' => true,
            'message' => 'Ordre récupéré avec succès',
            'data' => new OrderResource($data),
        ]);
    }

    public function update(OrderUpdateRequest $request, Order $order): JsonResponse
    {
        $updated = $this->orderService->update($order, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Ordre mis à jour avec succès',
            'data' => new OrderResource($updated),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
