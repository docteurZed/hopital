<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DispensationStoreRequestV2;
use App\Http\Requests\Admin\PharmacyStockStoreRequest;
use App\Http\Requests\Admin\PharmacyStockUpdateRequest;
use App\Http\Requests\Admin\PrescriptionStoreRequestV2;
use App\Models\PharmacyStock;
use App\Services\Admin\BillingService;
use App\Services\Admin\PharmacyWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PharmacyExecutionController extends Controller
{
    public function __construct(private readonly PharmacyWorkflowService $service) {}

    public function prescriptions(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
        ]);

        $paginator = $this->service->prescriptions($filters, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Prescriptions recuperees avec succes',
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function storePrescription(PrescriptionStoreRequestV2 $request): JsonResponse
    {
        $prescription = $this->service->createPrescription($request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Prescription creee avec succes',
            'data' => $prescription,
        ], 201);
    }

    public function dispensations(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
        ]);

        $paginator = $this->service->dispensations($filters, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Dispensations recuperees avec succes',
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function storeDispensation(DispensationStoreRequestV2 $request): JsonResponse
    {
        $dispensation = $this->service->createDispensation($request->validated(), $request->user(), app(BillingService::class));

        return response()->json([
            'status' => true,
            'message' => 'Dispensation enregistree avec succes',
            'data' => $dispensation,
        ], 201);
    }

    public function stocks(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PHARMACY_STOCK->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'medication_id' => ['nullable', 'integer', 'exists:medications,id'],
            'low_stock' => ['nullable', 'boolean'],
        ]);

        $paginator = $this->service->stocks($filters, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Stocks pharmacie recuperes avec succes',
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function storeStock(PharmacyStockStoreRequest $request): JsonResponse
    {
        $stock = $this->service->createStock($request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Entree de stock enregistree avec succes',
            'data' => $stock,
        ], 201);
    }

    public function updateStock(PharmacyStockUpdateRequest $request, PharmacyStock $stock): JsonResponse
    {
        $stock = $this->service->updateStock($stock, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Stock mis a jour avec succes',
            'data' => $stock,
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
