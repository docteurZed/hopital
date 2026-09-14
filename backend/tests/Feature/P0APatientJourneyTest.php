<?php

use App\Models\Patient;
use App\Models\EpisodeOfCare;
use App\Models\Encounter;
use App\Models\EncounterLink;
use App\Models\User;
use App\Services\Admin\AdmissionService;
use App\Services\Admin\EpisodeService;
use App\Services\Admin\EncounterService;
use App\Services\Admin\OrderService;
use App\Services\Admin\VisitService;

function createPatientForJourneyTest(): Patient
{
    return Patient::query()->create([
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'phone' => '0000000000',
    ]);
}

test('can create episode of care', function () {
    $patient = createPatientForJourneyTest();
    
    $episodeService = new EpisodeService();
    $episode = $episodeService->createEpisode(
        $patient,
        'Initial consultation for hypertension',
        'First appointment'
    );
    
    expect($episode)->toBeInstanceOf(EpisodeOfCare::class);
    expect($episode->patient_id)->toBe($patient->id);
    expect($episode->status)->toBe('open');
    expect($patient->episodes()->count())->toBe(1);
});

test('can create encounter', function () {
    $patient = createPatientForJourneyTest();
    $episodeService = new EpisodeService();
    $episode = $episodeService->createEpisode($patient);
    
    $encounterService = new EncounterService();
    $encounter = $encounterService->createEncounter(
        $patient,
        $episode,
        'initial',
        'First consultation'
    );
    
    expect($encounter)->toBeInstanceOf(Encounter::class);
    expect($encounter->patient_id)->toBe($patient->id);
    expect($encounter->episode_of_care_id)->toBe($episode->id);
    expect($encounter->type)->toBe('initial');
});

test('can create follow-up encounter', function () {
    $patient = createPatientForJourneyTest();
    $episodeService = new EpisodeService();
    $episode = $episodeService->createEpisode($patient);
    
    $encounterService = new EncounterService();
    $initialEncounter = $encounterService->createEncounter(
        $patient,
        $episode,
        'initial',
        'First consultation'
    );
    
    $followUpEncounter = $encounterService->createFollowUpEncounter(
        $initialEncounter,
        'Control after first consultation'
    );
    
    expect($followUpEncounter)->toBeInstanceOf(Encounter::class);
    expect($followUpEncounter->episode_of_care_id)->toBe($episode->id);
    expect($followUpEncounter->type)->toBe('follow_up');
    
    // Vérifier le lien
    $chain = $encounterService->getFollowUpChain($initialEncounter);
    expect(count($chain))->toBe(2);
});

test('use case 1: First consultation', function () {
    $patient = createPatientForJourneyTest();
    
    $episodeService = new EpisodeService();
    $episode = $episodeService->createEpisode($patient, 'New hypertension case');
    
    $encounterService = new EncounterService();
    $encounter = $encounterService->createEncounter(
        $patient,
        $episode,
        'initial',
        'First consultation'
    );
    
    expect($episode->status)->toBe('open');
    expect($encounter->type)->toBe('initial');
    expect($patient->episodes()->count())->toBeGreaterThan(0);
});

test('admission creates and links an episode, encounter, and visit', function () {
    $patient = createPatientForJourneyTest();
    $user = User::factory()->create();

    $visit = app(AdmissionService::class)->openVisit([
        'patient_id' => $patient->id,
        'notes' => 'Initial clinical assessment',
    ], $user);

    expect($visit->encounter_id)->not->toBeNull();

    $encounter = Encounter::query()->findOrFail($visit->encounter_id);
    expect($encounter->patient_id)->toBe($patient->id);
    expect($encounter->visit_id)->toBe($visit->id);
    expect($encounter->episode->patient_id)->toBe($patient->id);
});

test('admission can create a linked follow-up in an existing episode', function () {
    $patient = createPatientForJourneyTest();
    $user = User::factory()->create();
    $initialVisit = app(AdmissionService::class)->openVisit([
        'patient_id' => $patient->id,
    ], $user);
    $initialEncounter = Encounter::query()->findOrFail($initialVisit->encounter_id);
    app(VisitService::class)->close($initialVisit->fresh());

    $followUpVisit = app(AdmissionService::class)->openVisit([
        'patient_id' => $patient->id,
        'episode_of_care_id' => $initialEncounter->episode_of_care_id,
        'follow_up_of_encounter_id' => $initialEncounter->id,
    ], $user);

    $followUpEncounter = Encounter::query()->findOrFail($followUpVisit->encounter_id);
    expect($followUpEncounter->type)->toBe('follow_up');
    expect($followUpEncounter->episode_of_care_id)->toBe($initialEncounter->episode_of_care_id);
    expect(EncounterLink::query()->where([
        'source_encounter_id' => $initialEncounter->id,
        'target_encounter_id' => $followUpEncounter->id,
        'link_type' => 'follow_up',
    ])->exists())->toBeTrue();
});

test('orders created from a visit inherit its encounter', function () {
    $patient = createPatientForJourneyTest();
    $user = User::factory()->create();
    $visit = app(AdmissionService::class)->openVisit([
        'patient_id' => $patient->id,
    ], $user);

    $order = app(OrderService::class)->create([
        'visit_id' => $visit->id,
        'items' => [],
    ], $user);

    expect($order->encounter_id)->toBe($visit->encounter_id);
});

test('closing a visit completes its encounter', function () {
    $patient = createPatientForJourneyTest();
    $user = User::factory()->create();
    $visit = app(AdmissionService::class)->openVisit([
        'patient_id' => $patient->id,
    ], $user);

    app(VisitService::class)->update($visit, [
        'status' => 'completed',
        'closed_at' => now(),
    ]);

    expect(Encounter::query()->findOrFail($visit->encounter_id)->status)->toBe('completed');
});

test('use case 4: New pathology doesn\'t overwrite previous episode', function () {
    $patient = createPatientForJourneyTest();
    
    $episodeService = new EpisodeService();
    
    // First episode
    $episode1 = $episodeService->createEpisode($patient, 'Hypertension');
    
    // Close first episode
    $episodeService->closeEpisode($episode1);
    
    // New episode
    $episode2 = $episodeService->createEpisode($patient, 'Traumatism');
    
    // Both should exist
    expect($patient->episodes()->count())->toBe(2);
    expect($episodeService->getOpenEpisodes($patient)->count())->toBe(1);
});
