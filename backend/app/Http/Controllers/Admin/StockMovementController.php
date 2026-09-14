<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\StockMovementResource;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(PermissionEnum::VIEW_PHARMACY_STOCK->value), 403);
        $filters = $request->validate(['pharmacy_stock_id' => ['nullable', 'integer', 'exists:pharmacy_stocks,id'], 'consumable_stock_id' => ['nullable', 'integer', 'exists:consumable_stocks,id'], 'page' => ['nullable', 'integer'], 'per_page' => ['nullable', 'integer', 'min:5', 'max:100']]);
        $page = StockMovement::query()->with('recorder')->when($filters['pharmacy_stock_id'] ?? null, fn ($query, $id) => $query->where('pharmacy_stock_id', $id))->when($filters['consumable_stock_id'] ?? null, fn ($query, $id) => $query->where('consumable_stock_id', $id))->latest('occurred_at')->paginate((int) ($filters['per_page'] ?? 30));

        return response()->json(['status' => true, 'data' => StockMovementResource::collection($page->items()), 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()]]);
    }
}
