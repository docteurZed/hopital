<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\HospitalBedResource;
use App\Http\Resources\Admin\HospitalRoomResource;
use App\Models\HospitalBed;
use App\Models\HospitalRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HospitalRoomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate(['unit_id' => ['required', 'integer', 'exists:units,id']]);
        $rooms = HospitalRoom::query()->where('unit_id', $data['unit_id'])->with('beds')->orderBy('code')->get();

        return response()->json(['status' => true, 'data' => HospitalRoomResource::collection($rooms)]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('hospital_rooms', 'code')->where('unit_id', $request->integer('unit_id'))],
            'name' => ['nullable', 'string', 'max:100'],
            'room_type' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $room = HospitalRoom::query()->create($data);

        return response()->json(['status' => true, 'data' => new HospitalRoomResource($room->load('beds'))], 201);
    }

    public function update(Request $request, HospitalRoom $hospitalRoom): JsonResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('hospital_rooms', 'code')->where('unit_id', $hospitalRoom->unit_id)->ignore($hospitalRoom->id)],
            'name' => ['nullable', 'string', 'max:100'],
            'room_type' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $hospitalRoom->update($data);

        return response()->json(['status' => true, 'data' => new HospitalRoomResource($hospitalRoom->fresh('beds'))]);
    }

    public function storeBed(Request $request, HospitalRoom $hospitalRoom): JsonResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('hospital_beds', 'code')->where('hospital_room_id', $hospitalRoom->id)],
            'status' => ['nullable', Rule::in(['available', 'maintenance', 'inactive'])],
        ]);
        $bed = $hospitalRoom->beds()->create($data);

        return response()->json(['status' => true, 'data' => new HospitalBedResource($bed->load('room'))], 201);
    }

    public function updateBed(Request $request, HospitalBed $hospitalBed): JsonResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('hospital_beds', 'code')->where('hospital_room_id', $hospitalBed->hospital_room_id)->ignore($hospitalBed->id)],
            'status' => ['sometimes', Rule::in(['available', 'maintenance', 'inactive'])],
        ]);
        $hospitalBed->update($data);

        return response()->json(['status' => true, 'data' => new HospitalBedResource($hospitalBed->fresh('room'))]);
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless($request->user()?->can(PermissionEnum::MANAGE_HOSPITALIZATIONS->value), 403);
    }
}
