<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Enums\PermissionEnum;
use App\Http\Requests\Admin\SettingRequest;
use App\Http\Resources\Admin\SettingResource;
use App\Models\Setting;
use App\Services\Admin\SettingService;

class SettingController extends Controller
{
    public function __construct(protected SettingService $settingService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_SETTINGS->value);

        return response()->json([
            'status' => true,
            'message' => 'Paramètres récupérés avec succès',
            'data' => SettingResource::collection(
                $this->settingService->getAll()
            ),
        ]);
    }

    public function update(SettingRequest $request, Setting $setting): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::UPDATE_SETTINGS->value);

        $updatedSetting = $this->settingService->update($request->validated(), $setting);

        return response()->json([
            'status' => true,
            'message' => 'Paramètre mis à jour avec succès',
            'data' => new SettingResource($updatedSetting),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
