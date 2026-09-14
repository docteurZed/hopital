<?php

use App\Models\Encounter;
use App\Models\EpisodeOfCare;
use App\Models\MedicalDocument;
use App\Models\Patient;

test('a private medical document belongs to a patient and may be linked to an encounter', function () {
    $patient = Patient::query()->create(['first_name' => 'Nina', 'last_name' => 'Kamara', 'phone' => '0303030303']);
    $episode = EpisodeOfCare::query()->create(['patient_id' => $patient->id, 'status' => 'open', 'opened_at' => now()]);
    $encounter = Encounter::query()->create(['patient_id' => $patient->id, 'episode_of_care_id' => $episode->id, 'type' => 'initial', 'status' => 'in_progress']);

    $document = MedicalDocument::query()->create([
        'patient_id' => $patient->id,
        'encounter_id' => $encounter->id,
        'document_type' => 'external_result',
        'title' => 'Résultat externe',
        'original_name' => 'resultat.pdf',
        'path' => 'medical-documents/' . $patient->id . '/resultat.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024,
    ]);

    expect($patient->medicalDocuments()->count())->toBe(1);
    expect($document->encounter->is($encounter))->toBeTrue();
});
