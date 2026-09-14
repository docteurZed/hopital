<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClinicalFormTemplateRequest;
use App\Http\Resources\Admin\ClinicalFormTemplateResource;
use App\Models\ClinicalFormTemplate;
use App\Services\Admin\ClinicalFormService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalFormTemplateController extends Controller
{
    public function __construct(private readonly ClinicalFormService $clinicalFormService) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensureAnyPermission($request, [PermissionEnum::VIEW_CONSULTATIONS->value, PermissionEnum::VIEW_CARE->value, PermissionEnum::VIEW_SETTINGS->value, PermissionEnum::UPDATE_SETTINGS->value]);

        $templates = ClinicalFormTemplate::query()
            ->with('sections.fields')
            ->when($request->integer('unit_id'), fn ($query, $unitId) => $query->where('unit_id', $unitId))
            ->when($request->string('module_type')->toString(), fn ($query, $moduleType) => $query->where('module_type', $moduleType))
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['status' => true, 'data' => ClinicalFormTemplateResource::collection($templates)]);
    }

    public function show(Request $request, ClinicalFormTemplate $clinicalFormTemplate): JsonResponse
    {
        $this->ensureAnyPermission($request, [PermissionEnum::VIEW_CONSULTATIONS->value, PermissionEnum::VIEW_CARE->value, PermissionEnum::VIEW_SETTINGS->value, PermissionEnum::UPDATE_SETTINGS->value]);

        return response()->json([
            'status' => true,
            'data' => new ClinicalFormTemplateResource($clinicalFormTemplate->load('sections.fields')),
        ]);
    }

    public function store(ClinicalFormTemplateRequest $request): JsonResponse
    {
        $template = $this->clinicalFormService->createTemplate($request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'data' => new ClinicalFormTemplateResource($template),
        ], 201);
    }

    public function update(ClinicalFormTemplateRequest $request, ClinicalFormTemplate $clinicalFormTemplate): JsonResponse
    {
        $template = $this->clinicalFormService->updateTemplate($clinicalFormTemplate, $request->validated());

        return response()->json([
            'status' => true,
            'data' => new ClinicalFormTemplateResource($template),
        ]);
    }

    public function publish(Request $request, ClinicalFormTemplate $clinicalFormTemplate): JsonResponse
    {
        $this->ensureAnyPermission($request, [PermissionEnum::UPDATE_CONSULTATIONS->value, PermissionEnum::UPDATE_SETTINGS->value]);
        $template = $this->clinicalFormService->publishTemplate($clinicalFormTemplate);

        return response()->json([
            'status' => true,
            'data' => new ClinicalFormTemplateResource($template),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user()?->can($permission)) {
            abort(403);
        }
    }

    private function ensureAnyPermission(Request $request, array $permissions): void
    {
        if (!$request->user() || !$request->user()->hasAnyPermission($permissions)) abort(403);
    }
}
