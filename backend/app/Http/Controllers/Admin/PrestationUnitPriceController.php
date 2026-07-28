<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PrestationUnitPriceRequest;
use App\Http\Resources\Admin\PrestationUnitPriceResource;
use App\Models\PrestationUnit;
use App\Models\PrestationUnitPrice;
use App\Services\Admin\PrestationUnitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrestationUnitPriceController extends Controller
{
    public function __construct(protected PrestationUnitService $prestationService) {}

    public function store(PrestationUnitPriceRequest $request, PrestationUnit $prestationUnit): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::MANAGE_PRESTATION_PRICES->value);

        $price = $this->prestationService->addPrice($prestationUnit, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Tarif ajouté avec succès',
            'data' => new PrestationUnitPriceResource($price),
        ], 201);
    }

    public function update(PrestationUnitPriceRequest $request, PrestationUnit $prestationUnit, PrestationUnitPrice $price): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::MANAGE_PRESTATION_PRICES->value);
        abort_unless($price->prestation_unit_id === $prestationUnit->id, 404);

        $updated = $this->prestationService->updatePrice($price, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Tarif mis à jour avec succès',
            'data' => new PrestationUnitPriceResource($updated),
        ]);
    }

    public function destroy(Request $request, PrestationUnit $prestationUnit, PrestationUnitPrice $price): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::MANAGE_PRESTATION_PRICES->value);
        abort_unless($price->prestation_unit_id === $prestationUnit->id, 404);

        $this->prestationService->deletePrice($price);

        return response()->json(['status' => true, 'message' => 'Tarif supprimé avec succès']);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, "Vous n'êtes pas autorisé à effectuer cette action.");
        }
    }
}
