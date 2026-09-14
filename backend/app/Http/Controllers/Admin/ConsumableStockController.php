<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConsumableIssuanceRequest;
use App\Http\Requests\Admin\ConsumableStockRequest;
use App\Models\ConsumableStock;
use App\Models\Visit;
use App\Services\Admin\BillingService;
use App\Services\Admin\ConsumableStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsumableStockController extends Controller
{
    public function __construct(private readonly ConsumableStockService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_CONSUMABLES->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'consumable_id' => ['nullable', 'integer', 'exists:consumables,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'low_stock' => ['nullable', 'boolean'],
        ]);

        $paginator = $this->service->paginate($filters, $request->user());

        return response()->json([
            'status' => true,
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(ConsumableStockRequest $request): JsonResponse
    {
        $stock = $this->service->create($request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Entrée de stock enregistrée avec succès',
            'data' => $stock,
        ], 201);
    }

    public function update(ConsumableStockRequest $request, ConsumableStock $consumableStock): JsonResponse
    {
        $stock = $this->service->update($consumableStock, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Stock mis à jour avec succès',
            'data' => $stock,
        ]);
    }

    public function issuances(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_CONSUMABLES->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
        ]);

        $paginator = $this->service->issuances($filters, $request->user());

        return response()->json([
            'status' => true,
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function issue(ConsumableIssuanceRequest $request): JsonResponse
    {
        $visit = Visit::query()->findOrFail((int) $request->validated('visit_id'));

        $issuance = $this->service->issue($visit, $request->validated(), $request->user(), app(BillingService::class));

        return response()->json([
            'status' => true,
            'message' => 'Consommables délivrés et facturés avec succès',
            'data' => $issuance,
        ], 201);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
