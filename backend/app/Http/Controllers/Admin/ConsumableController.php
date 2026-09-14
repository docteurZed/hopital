<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConsumableRequest;
use App\Http\Resources\Admin\ConsumableResource;
use App\Models\Consumable;
use App\Services\Admin\ConsumableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsumableController extends Controller
{
    public function __construct(private readonly ConsumableService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_CONSUMABLES->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $result = $this->service->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'data' => ConsumableResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function show(Request $request, Consumable $consumable): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_CONSUMABLES->value);

        return response()->json([
            'status' => true,
            'data' => new ConsumableResource($consumable->load('stocks')),
        ]);
    }

    public function store(ConsumableRequest $request): JsonResponse
    {
        $consumable = $this->service->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Consommable créé avec succès',
            'data' => new ConsumableResource($consumable),
        ], 201);
    }

    public function update(ConsumableRequest $request, Consumable $consumable): JsonResponse
    {
        $consumable = $this->service->update($consumable, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Consommable mis à jour avec succès',
            'data' => new ConsumableResource($consumable),
        ]);
    }

    public function destroy(Request $request, Consumable $consumable): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::DELETE_CONSUMABLES->value);

        $this->service->delete($consumable);

        return response()->json(['status' => true, 'message' => 'Consommable supprimé avec succès']);
    }

    public function toggleStatus(Request $request, Consumable $consumable): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_CONSUMABLES->value);

        $consumable = $this->service->toggleStatus($consumable);

        return response()->json([
            'status' => true,
            'message' => 'Statut mis à jour avec succès',
            'data' => new ConsumableResource($consumable),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
