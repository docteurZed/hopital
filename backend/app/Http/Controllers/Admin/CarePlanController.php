<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Models\Visit;
use App\Services\Admin\CarePlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarePlanController extends Controller
{
    public function __construct(private readonly CarePlanService $service) {}

    public function store(Request $request, Visit $visit): JsonResponse
    {
        abort_unless($request->user()?->can(PermissionEnum::CREATE_CARE->value), 403);
        $data = $request->validate([
            'encounter_id' => ['nullable', 'integer', 'exists:encounters,id'],
            'order_item_id' => ['nullable', 'integer', 'exists:order_items,id'],
            'prestation_unit_id' => ['required', 'integer', 'exists:prestation_units,id'],
            'title' => ['required', 'string', 'max:255'],
            'medication_id' => ['nullable', 'integer', 'exists:medications,id'],
            'medication_source' => ['nullable', 'in:center,patient'],
            'medication_name' => ['nullable', 'string', 'max:255'],
            'frequency' => ['nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string'],
            'occurrences' => ['required', 'array', 'min:1'],
            'occurrences.*.scheduled_at' => ['required', 'date'],
            'occurrences.*.time_label' => ['nullable', 'string', 'max:50'],
            'occurrences.*.dose' => ['nullable', 'string', 'max:255'],
            'occurrences.*.instructions' => ['nullable', 'string'],
        ]);

        return response()->json(['status' => true, 'data' => $this->service->create($visit, $data, $request->user())], 201);
    }
}