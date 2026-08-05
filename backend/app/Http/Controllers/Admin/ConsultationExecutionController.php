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
            'data' => new ConsultationResourceV2($consultation),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
