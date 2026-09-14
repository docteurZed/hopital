<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\HospitalBedResource;
use App\Models\HospitalBed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HospitalBedController extends Controller
{
    public function available(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(PermissionEnum::MANAGE_HOSPITALIZATIONS->value), 403);

        $filters = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:units,id'],
        ]);

        $beds = HospitalBed::query()
            ->where('status', 'available')
            ->whereHas('room', fn ($query) => $query->where('unit_id', $filters['unit_id'])->where('is_active', true))
            ->with('room')
            ->orderBy('hospital_room_id')
            ->orderBy('code')
            ->get();

        return response()->json([
            'status' => true,
            'data' => HospitalBedResource::collection($beds),
        ]);
    }
}
