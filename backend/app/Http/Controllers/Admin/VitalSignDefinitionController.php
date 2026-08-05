<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Models\VitalSignDefinition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VitalSignDefinitionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        $query = VitalSignDefinition::query()->with('referenceRanges')->orderBy('display_order');

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->string('is_active')->toString(), FILTER_VALIDATE_BOOL));
        }

        return response()->json([
            'status' => true,
            'message' => 'Constantes disponibles récupérées avec succès',
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_VISITS->value);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:vital_sign_definitions,code'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['nullable', 'string', 'max:50'],
            'value_type' => ['nullable', 'in:numeric,text,boolean'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:1'],
            'reference_ranges' => ['nullable', 'array'],
            'reference_ranges.*.gender' => ['nullable', 'in:male,female'],
            'reference_ranges.*.age_min_months' => ['required', 'integer', 'min:0'],
            'reference_ranges.*.age_max_months' => ['nullable', 'integer', 'min:0'],
            'reference_ranges.*.normal_min' => ['nullable', 'numeric'],
            'reference_ranges.*.normal_max' => ['nullable', 'numeric'],
            'reference_ranges.*.normal_text' => ['nullable', 'string', 'max:255'],
        ]);

        $definition = DB::transaction(function () use ($validated) {
            $ranges = $validated['reference_ranges'] ?? [];
            unset($validated['reference_ranges']);

            $definition = VitalSignDefinition::create($validated);

            if ($ranges !== []) {
                $definition->referenceRanges()->createMany($ranges);
            }

            return $definition->fresh('referenceRanges');
        });

        return response()->json([
            'status' => true,
            'message' => 'Constante créée avec succès',
            'data' => $definition,
        ], 201);
    }

    public function show(Request $request, VitalSignDefinition $vitalSignDefinition): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_VISITS->value);

        return response()->json([
            'status' => true,
            'message' => 'Constante récupérée avec succès',
            'data' => $vitalSignDefinition->load('referenceRanges'),
        ]);
    }

    public function update(Request $request, VitalSignDefinition $vitalSignDefinition): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_VISITS->value);

        $validated = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', 'unique:vital_sign_definitions,code,' . $vitalSignDefinition->id],
            'name' => ['sometimes', 'string', 'max:150'],
            'unit' => ['nullable', 'string', 'max:50'],
            'value_type' => ['sometimes', 'in:numeric,text,boolean'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'display_order' => ['sometimes', 'integer', 'min:1'],
            'reference_ranges' => ['nullable', 'array'],
            'reference_ranges.*.gender' => ['nullable', 'in:male,female'],
            'reference_ranges.*.age_min_months' => ['required', 'integer', 'min:0'],
            'reference_ranges.*.age_max_months' => ['nullable', 'integer', 'min:0'],
            'reference_ranges.*.normal_min' => ['nullable', 'numeric'],
            'reference_ranges.*.normal_max' => ['nullable', 'numeric'],
            'reference_ranges.*.normal_text' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = DB::transaction(function () use ($vitalSignDefinition, $validated) {
            $ranges = $validated['reference_ranges'] ?? null;
            unset($validated['reference_ranges']);

            $vitalSignDefinition->update($validated);

            if (is_array($ranges)) {
                $vitalSignDefinition->referenceRanges()->delete();
                if ($ranges !== []) {
                    $vitalSignDefinition->referenceRanges()->createMany($ranges);
                }
            }

            return $vitalSignDefinition->fresh('referenceRanges');
        });

        return response()->json([
            'status' => true,
            'message' => 'Constante mise à jour avec succès',
            'data' => $updated,
        ]);
    }

    public function destroy(Request $request, VitalSignDefinition $vitalSignDefinition): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_VISITS->value);

        $vitalSignDefinition->delete();

        return response()->json([
            'status' => true,
            'message' => 'Constante supprimée avec succès',
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
