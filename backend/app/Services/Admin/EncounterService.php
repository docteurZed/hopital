<?php

namespace App\Services\Admin;

use App\Models\Encounter;
use App\Models\EncounterLink;
use App\Models\EpisodeOfCare;
use App\Models\Patient;
use App\Models\Visit;
use Exception;

class EncounterService
{
    /**
     * Créer un nouvel encounter dans un épisode
     */
    public function createEncounter(
        Patient $patient,
        EpisodeOfCare $episode,
        string $type = 'initial',
        string $notes = null,
        int $createdBy = null,
        Visit $visit = null
    ): Encounter {
        if ($type === 'follow_up' && $episode->activeEncounters()->count() === 0) {
            throw new Exception('Cannot create follow-up encounter without previous encounter in episode');
        }

        return Encounter::create([
            'patient_id' => $patient->id,
            'episode_of_care_id' => $episode->id,
            'visit_id' => $visit?->id,
            'type' => $type,
            'status' => 'scheduled',
            'created_by' => $createdBy,
            'notes' => $notes,
        ]);
    }

    /**
     * Récupérer un encounter par ID
     */
    public function getEncounter(int $encounterId): Encounter
    {
        return Encounter::with(['patient', 'episode', 'consultation', 'orders'])
            ->findOrFail($encounterId);
    }

    /**
     * Démarrer un encounter (in_progress)
     */
    public function startEncounter(Encounter $encounter): Encounter
    {
        $encounter->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        return $encounter->refresh();
    }

    /**
     * Terminer un encounter
     */
    public function completeEncounter(Encounter $encounter, string $notes = null): Encounter
    {
        $encounter->update([
            'status' => 'completed',
            'ended_at' => now(),
            'notes' => $notes,
        ]);

        return $encounter->refresh();
    }

    /**
     * Annuler un encounter
     */
    public function cancelEncounter(Encounter $encounter, string $reason = null): Encounter
    {
        $encounter->update([
            'status' => 'cancelled',
            'notes' => $reason,
        ]);

        return $encounter->refresh();
    }

    /**
     * Créer un encounter de suivi (follow-up) lié à un autre encounter
     */
    public function createFollowUpEncounter(
        Encounter $previousEncounter,
        string $reason = null,
        int $createdBy = null
    ): Encounter {
        // Créer le nouvel encounter dans le même épisode
        $followUpEncounter = $this->createEncounter(
            $previousEncounter->patient,
            $previousEncounter->episode,
            'follow_up',
            $reason,
            $createdBy
        );

        // Créer le lien
        EncounterLink::create([
            'source_encounter_id' => $previousEncounter->id,
            'target_encounter_id' => $followUpEncounter->id,
            'link_type' => 'follow_up',
            'reason' => $reason,
        ]);

        return $followUpEncounter;
    }

    /**
     * Créer une orientation (referral) vers un nouvel épisode/encounter
     */
    public function createReferral(
        Encounter $sourceEncounter,
        EpisodeOfCare $targetEpisode = null,
        string $reason = null,
        int $createdBy = null
    ): Encounter {
        // Si pas d'épisode cible, créer un nouveau
        if (!$targetEpisode) {
            $targetEpisode = EpisodeOfCare::create([
                'patient_id' => $sourceEncounter->patient_id,
                'status' => 'open',
                'reason' => 'Referral from encounter #' . $sourceEncounter->id,
                'opened_at' => now(),
            ]);
        }

        // Créer encounter dans l'épisode cible
        $referralEncounter = $this->createEncounter(
            $sourceEncounter->patient,
            $targetEpisode,
            'referral',
            $reason,
            $createdBy
        );

        // Créer le lien
        EncounterLink::create([
            'source_encounter_id' => $sourceEncounter->id,
            'target_encounter_id' => $referralEncounter->id,
            'link_type' => 'referral',
            'reason' => $reason,
        ]);

        return $referralEncounter;
    }

    /**
     * Obtenir la chaîne complète de suivi (follow-up chain)
     */
    public function getFollowUpChain(Encounter $encounter): array
    {
        $chain = [];
        $current = $encounter;

        // Remonter à la première encounter
        while ($current) {
            $linkedFrom = $current->linkedFromEncounters()
                ->where('link_type', 'follow_up')
                ->first();

            if ($linkedFrom) {
                $current = $linkedFrom->sourceEncounter;
                array_unshift($chain, $current);
            } else {
                break;
            }
        }

        // Ajouter l'encounter courant
        array_push($chain, $encounter);

        // Ajouter tous les suivants
        $toVisit = [$encounter];
        $visited = [$encounter->id];

        while (!empty($toVisit)) {
            $current = array_shift($toVisit);
            $followUps = $current->linkedEncounters()
                ->where('link_type', 'follow_up')
                ->get();

            foreach ($followUps as $link) {
                $nextEncounter = $link->targetEncounter;
                if (!in_array($nextEncounter->id, $visited)) {
                    $chain[] = $nextEncounter;
                    $toVisit[] = $nextEncounter;
                    $visited[] = $nextEncounter->id;
                }
            }
        }

        return $chain;
    }

    /**
     * Obtenir les encounters en file d'attente
     */
    public function getQueuedEncounters()
    {
        return Encounter::where('status', 'scheduled')
            ->with(['patient', 'episode'])
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Obtenir les encounters en cours
     */
    public function getInProgressEncounters()
    {
        return Encounter::where('status', 'in_progress')
            ->with(['patient', 'episode'])
            ->orderByDesc('started_at')
            ->get();
    }
}
