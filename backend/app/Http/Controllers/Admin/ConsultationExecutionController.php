<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConsultationDocumentRequest;
use App\Http\Resources\Admin\ConsultationResourceV2;
use App\Models\OrderItem;
use App\Services\Admin\ClinicalExecutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsultationExecutionController extends Controller
{
    public function __construct(private readonly ClinicalExecutionService $service) {}

    public function upsert(ConsultationDocumentRequest $request, OrderItem $orderItem): JsonResponse
    {
        $consultation = $this->service->upsertConsultation($orderItem, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Document de consultation enregistre avec succes',
            'data' => new ConsultationResourceV2($consultation, $this->service->resolveConstanteAbnormalFlags($consultation)),
        ]);
    }

    public function complete(Request $request, OrderItem $orderItem): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::COMPLETE_CONSULTATIONS->value);

        $consultation = $this->service->completeConsultation($orderItem, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Consultation terminee avec succes',
            'data' => new ConsultationResourceV2($consultation, $this->service->resolveConstanteAbnormalFlags($consultation)),
        ]);
    }

    public function queue(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_CONSULTATIONS->value);

        $paginator = $this->service->consultationQueue($request->user(), $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'status' => ['nullable', 'string'],
            'all' => ['nullable', 'boolean'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]));

        return response()->json([
            'status' => true,
            'data' => \App\Http\Resources\Admin\OrderItemResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, OrderItem $orderItem): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_CONSULTATIONS->value);

        $item = $this->service->consultationItem($orderItem, $request->user());

        return response()->json([
            'status' => true,
            'data' => new \App\Http\Resources\Admin\OrderItemResource($item),
        ]);
    }

    public function start(Request $request, OrderItem $orderItem): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::CREATE_CONSULTATIONS->value);

        $item = $this->service->startConsultation($orderItem, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Consultation démarrée avec succès',
            'data' => new \App\Http\Resources\Admin\OrderItemResource($item),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
