<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DispensationStoreRequestV2;
use App\Http\Requests\Admin\PrescriptionStoreRequestV2;
use App\Models\Prescription;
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
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
        ]);

        $paginator = $this->service->prescriptions($filters);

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

        $paginator = $this->service->dispensations($filters);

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

    public function storeDispensation(DispensationStoreRequestV2 $request, Prescription $prescription): JsonResponse
    {
        $dispensation = $this->service->createDispensation($prescription, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Dispensation enregistree avec succes',
            'data' => $dispensation,
        ], 201);
    }

    public function stocks(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);

        $paginator = $this->service->stocks($filters);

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

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
