<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PatientMedicalInfoRequest;
use App\Http\Resources\Admin\PatientMedicalInfoValueResource;
use App\Models\MedicalInfo;
use App\Models\Patient;
use App\Services\Admin\PatientMedicalInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientMedicalInfoController extends Controller
{
    public function __construct(private readonly PatientMedicalInfoService $service) {}

    public function index(Request $request, Patient $patient): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);

        return response()->json([
            'status' => true,
            'data' => PatientMedicalInfoValueResource::collection($this->service->list($patient)),
        ]);
    }

    public function upsert(PatientMedicalInfoRequest $request, Patient $patient, MedicalInfo $medicalInfo): JsonResponse
    {
        $value = $this->service->record($patient, $medicalInfo, $request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Information medicale enregistree avec succes',
            'data' => new PatientMedicalInfoValueResource($value->load(['definition', 'recorder'])),
        ]);
    }

    public function destroy(Request $request, Patient $patient, MedicalInfo $medicalInfo): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_PATIENTS->value);

        $this->service->delete($patient, $medicalInfo);

        return response()->json(['status' => true, 'message' => 'Information medicale retiree avec succes']);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }
}
