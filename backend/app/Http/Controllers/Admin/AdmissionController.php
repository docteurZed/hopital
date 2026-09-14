<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdmissionOpenVisitRequest;
use App\Http\Resources\Admin\VisitResource;
use App\Services\Admin\AdmissionService;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\Admin\PatientResource;
use Illuminate\Http\Request;
use App\Models\Patient;

class AdmissionController extends Controller
{
    public function __construct(private readonly AdmissionService $admissionService) {}

    public function openVisit(AdmissionOpenVisitRequest $request): JsonResponse
    {
        $visit = $this->admissionService->openVisit($request->validated(), $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Visite ouverte avec succès',
            'data' => new VisitResource($visit),
        ], 201);
    }

    public function context(Patient $patient): JsonResponse
    {
        $data = $this->admissionService->context($patient->id);

        return response()->json([
            'status' => true,
            'message' => 'Contexte patient récupéré avec succès',
            'data' => [
                'patient' => new PatientResource($data['patient']),
                'active_visit' => $data['active_visit'] ? new VisitResource($data['active_visit']) : null,
                'open_episodes' => $data['open_episodes'],
            ],
        ]);
    }
}
