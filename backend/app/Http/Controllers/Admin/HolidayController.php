<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HolidayRequest;
use App\Http\Resources\Admin\HolidayResource;
use App\Models\Holiday;
use App\Services\Admin\HolidayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    public function __construct(protected HolidayService $holidayService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_HOLIDAYS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->holidayService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Jours fériés récupérés avec succès',
            'data' => HolidayResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
        ]);
    }

    public function show(Holiday $holiday): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_HOLIDAYS->value);

        return response()->json([
            'status' => true,
            'message' => 'Jour férié récupéré avec succès',
            'data' => new HolidayResource($holiday),
        ]);
    }

    public function store(HolidayRequest $request): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::CREATE_HOLIDAYS->value);

        $holiday = $this->holidayService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Jour férié créé avec succès',
            'data' => new HolidayResource($holiday),
        ], 201);
    }

    public function update(HolidayRequest $request, Holiday $holiday): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_HOLIDAYS->value);

        $updatedHoliday = $this->holidayService->update($request->validated(), $holiday);

        return response()->json([
            'status' => true,
            'message' => 'Jour férié mis à jour avec succès',
            'data' => new HolidayResource($updatedHoliday),
        ]);
    }

    public function destroy(Holiday $holiday): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::DELETE_HOLIDAYS->value);

        $this->holidayService->delete($holiday);

        return response()->json([
            'status' => true,
            'message' => 'Jour férié supprimé avec succès',
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
