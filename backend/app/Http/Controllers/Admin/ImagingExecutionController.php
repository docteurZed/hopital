<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImagingReportUpsertRequest;
use App\Http\Resources\Admin\ImagingReportResource;
use App\Models\OrderItem;
use App\Services\Admin\ClinicalExecutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImagingExecutionController extends Controller
{
    public function __construct(private readonly ClinicalExecutionService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_IMAGING->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'status' => ['nullable', 'string', 'in:pending,validated'],
            'search' => ['nullable', 'string', 'max:255'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);

        $paginator = $this->service->listImagingReports($filters, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Rapports d imagerie recuperes avec succes',
            'data' => ImagingReportResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_IMAGING->value);

        $filters = $request->validate([
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'search' => ['nullable', 'string', 'max:255'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);

        return response()->json([
            'status' => true,
            'data' => $this->service->imagingReportStats($filters, $request->user()),
        ]);
    }

    public function upsert(ImagingReportUpsertRequest $request, OrderItem $orderItem): JsonResponse
    {
        $report = $this->service->upsertImagingReport($orderItem, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Rapport d imagerie enregistre avec succes',
            'data' => new ImagingReportResource($report),
        ]);
    }

    public function start(Request $request, OrderItem $orderItem): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::CREATE_IMAGING->value);
        $report = $this->service->startImagingReport($orderItem, $request->user());

        return response()->json(['status' => true, 'data' => new ImagingReportResource($report)]);
    }

    public function validateReport(Request $request, OrderItem $orderItem): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VALIDATE_IMAGING_REPORTS->value);

        $report = $this->service->validateImagingReport($orderItem, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Rapport d imagerie valide avec succes',
            'data' => new ImagingReportResource($report),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
