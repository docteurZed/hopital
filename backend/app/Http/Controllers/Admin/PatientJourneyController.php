<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\EncounterResource;
use App\Http\Resources\Admin\EpisodeOfCareResource;
use App\Models\Encounter;
use App\Models\EpisodeOfCare;
use App\Models\Patient;
use App\Services\Admin\EncounterService;
use App\Services\Admin\EpisodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientJourneyController extends Controller
{
    public function __construct(
        private readonly EpisodeService $episodeService,
        private readonly EncounterService $encounterService,
    ) {}

    public function episodes(Request $request, Patient $patient): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);

        $episodes = $patient->episodes()
            ->with(['encounters' => fn ($query) => $query->with(['consultation', 'visit', 'orders.items'])])
            ->orderByDesc('opened_at')
            ->get();

        return response()->json(['status' => true, 'data' => EpisodeOfCareResource::collection($episodes)]);
    }

    public function createEpisode(Request $request, Patient $patient): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::CREATE_VISITS->value);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000'], 'notes' => ['nullable', 'string']]);

        return response()->json(['status' => true, 'data' => new EpisodeOfCareResource(
            $this->episodeService->createEpisode($patient, $data['reason'], $data['notes'] ?? null)
        )], 201);
    }

    public function showEncounter(Request $request, Encounter $encounter): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_PATIENTS->value);

        return response()->json(['status' => true, 'data' => new EncounterResource(
            $this->encounterService->getEncounter($encounter->id)->load(['visit', 'consultation', 'orders.items'])
        )]);
    }

    public function createFollowUp(Request $request, Encounter $encounter): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::CREATE_VISITS->value);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);

        return response()->json(['status' => true, 'data' => new EncounterResource(
            $this->encounterService->createFollowUpEncounter($encounter, $data['reason'] ?? null, $request->user()->id)
        )], 201);
    }

    public function closeEpisode(Request $request, EpisodeOfCare $episode): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::COMPLETE_VISITS->value);
        $data = $request->validate(['notes' => ['nullable', 'string']]);

        return response()->json(['status' => true, 'data' => new EpisodeOfCareResource(
            $this->episodeService->closeEpisode($episode, $data['notes'] ?? null)
        )]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->can($permission), 403);
    }
}