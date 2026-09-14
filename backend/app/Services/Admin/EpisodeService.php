<?php

namespace App\Services\Admin;

use App\Models\EpisodeOfCare;
use App\Models\Patient;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class EpisodeService
{
    /**
     * Créer un nouvel épisode de soins pour un patient
     */
    public function createEpisode(
        Patient $patient,
        string $reason = null,
        string $notes = null
    ): EpisodeOfCare {
        return EpisodeOfCare::create([
            'patient_id' => $patient->id,
            'status' => 'open',
            'reason' => $reason,
            'notes' => $notes,
            'opened_at' => now(),
        ]);
    }

    /**
     * Récupérer un épisode par ID
     */
    public function getEpisode(int $episodeId): EpisodeOfCare
    {
        return EpisodeOfCare::findOrFail($episodeId);
    }

    /**
     * Récupérer les épisodes ouverts d'un patient
     */
    public function getOpenEpisodes(Patient $patient): Collection
    {
        return $patient->episodes()->open()->get();
    }

    /**
     * Récupérer tous les épisodes d'un patient avec pagination optionnelle
     */
    public function getPatientEpisodes(Patient $patient, int $perPage = 20)
    {
        return $patient->episodes()
            ->with('encounters')
            ->orderByDesc('opened_at')
            ->paginate($perPage);
    }

    /**
     * Fermer un épisode de soins
     */
    public function closeEpisode(EpisodeOfCare $episode, string $notes = null): EpisodeOfCare
    {
        $episode->update([
            'status' => 'closed',
            'closed_at' => now(),
            'notes' => $notes,
        ]);

        return $episode->refresh();
    }

    /**
     * Suspendre un épisode (pause temporaire)
     */
    public function suspendEpisode(EpisodeOfCare $episode, string $reason = null): EpisodeOfCare
    {
        $episode->update([
            'status' => 'suspended',
            'notes' => $reason,
        ]);

        return $episode->refresh();
    }

    /**
     * Réouvrir un épisode suspendu
     */
    public function reopenEpisode(EpisodeOfCare $episode): EpisodeOfCare
    {
        if ($episode->status !== 'suspended') {
            throw new Exception('Only suspended episodes can be reopened');
        }

        $episode->update([
            'status' => 'open',
        ]);

        return $episode->refresh();
    }

    /**
     * Obtenir le résumé d'un épisode (avec encounters et consultations)
     */
    public function getEpisodeSummary(EpisodeOfCare $episode): array
    {
        $encounters = $episode->encounters()
            ->with(['consultation', 'orders'])
            ->orderByDesc('created_at')
            ->get();

        return [
            'episode' => $episode,
            'encounters_count' => $encounters->count(),
            'encounters' => $encounters,
            'status' => $episode->status,
            'opened_at' => $episode->opened_at,
            'closed_at' => $episode->closed_at,
        ];
    }
}
