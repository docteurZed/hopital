<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AppointmentResource;
use App\Models\Appointment;
use App\Services\Admin\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function __construct(private readonly AppointmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize($request, PermissionEnum::VIEW_VISITS->value);
        $filters = $request->validate(['date' => ['nullable', 'date'], 'unit_id' => ['nullable', 'integer', 'exists:units,id'], 'professional_id' => ['nullable', 'integer', 'exists:users,id'], 'status' => ['nullable', Rule::in(['scheduled', 'confirmed', 'checked_in', 'completed', 'cancelled', 'no_show'])], 'page' => ['nullable', 'integer'], 'per_page' => ['nullable', 'integer', 'max:100']]);
        $page = $this->service->paginate($filters);
        return response()->json(['status' => true, 'data' => AppointmentResource::collection($page->items()), 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize($request, PermissionEnum::CREATE_VISITS->value);
        $appointment = $this->service->create($this->payload($request));
        return response()->json(['status' => true, 'data' => new AppointmentResource($appointment->load(['patient', 'unit', 'professional', 'resource']))], 201);
    }

    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize($request, PermissionEnum::UPDATE_VISITS->value);
        return response()->json(['status' => true, 'data' => new AppointmentResource($this->service->update($appointment, $this->payload($request, false)))]);
    }

    public function transition(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize($request, PermissionEnum::UPDATE_VISITS->value);
        $data = $request->validate(['status' => ['required', Rule::in(['confirmed', 'checked_in', 'no_show', 'cancelled'])], 'reason' => ['nullable', 'string']]);
        return response()->json(['status' => true, 'data' => new AppointmentResource($this->service->transition($appointment, $data['status'], $request->user(), $data['reason'] ?? null))]);
    }

    private function payload(Request $request, bool $required = true): array
    {
        return $request->validate(['patient_id' => [$required ? 'required' : 'sometimes', 'integer', 'exists:patients,id'], 'unit_id' => ['nullable', 'integer', 'exists:units,id'], 'professional_id' => ['nullable', 'integer', 'exists:users,id'], 'appointment_resource_id' => ['nullable', 'integer', 'exists:appointment_resources,id'], 'type' => [$required ? 'required' : 'sometimes', Rule::in(['consultation', 'follow_up', 'laboratory', 'imaging', 'care', 'procedure', 'other'])], 'start_at' => [$required ? 'required' : 'sometimes', 'date'], 'end_at' => [$required ? 'required' : 'sometimes', 'date'], 'reason' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string'], 'source' => ['nullable', 'string', 'max:100']]);
    }

    private function authorize(Request $request, string $permission): void { abort_unless($request->user()?->can($permission), 403); }
}
