<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HospitalizationUpdateRequest;
use App\Http\Resources\Admin\OrderItemResource;
use App\Models\OrderItem;
use App\Services\Admin\ClinicalExecutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HospitalizationExecutionController extends Controller
{
    public function __construct(private readonly ClinicalExecutionService $service) {}

    public function update(HospitalizationUpdateRequest $request, OrderItem $orderItem): JsonResponse
    {
        return response()->json(['status' => true, 'data' => new OrderItemResource($this->service->updateHospitalization($orderItem, $request->validated(), $request->user()))]);
    }

    public function discharge(Request $request, OrderItem $orderItem): JsonResponse
    {
        abort_unless($request->user()?->can(PermissionEnum::MANAGE_HOSPITALIZATIONS->value), 403);
        return response()->json(['status' => true, 'data' => new OrderItemResource($this->service->dischargeHospitalization($orderItem, $request->user()))]);
    }
}