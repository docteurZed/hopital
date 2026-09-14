<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Encounter extends Model
{
    protected $fillable = [
        'patient_id',
        'episode_of_care_id',
        'visit_id',
        'type',
        'status',
        'started_at',
        'ended_at',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * L'encounter appartient à un patient
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * L'encounter appartient à un épisode de soins
     */
    public function episode(): BelongsTo
    {
        return $this->belongsTo(EpisodeOfCare::class, 'episode_of_care_id');
    }

    /**
     * L'encounter peut être lié optionnellement à une visit
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    /**
     * Celui qui a créé l'encounter
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Un encounter peut avoir une consultation
     */
    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class, 'encounter_id');
    }

    /**
     * Un encounter peut avoir plusieurs orders
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'encounter_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function originatingAppointments()
    {
        return $this->hasMany(Appointment::class, 'origin_encounter_id');
    }

    public function medicalDocuments()
    {
        return $this->hasMany(MedicalDocument::class);
    }

    /**
     * Encounters qui découlent de celui-ci (follow-ups, referrals, etc.)
     */
    public function linkedEncounters(): HasMany
    {
        return $this->hasMany(EncounterLink::class, 'source_encounter_id');
    }

    /**
     * Encounters dont celui-ci découle
     */
    public function linkedFromEncounters(): HasMany
    {
        return $this->hasMany(EncounterLink::class, 'target_encounter_id');
    }

    /**
     * Scopes
     */
    public function scopeCompleted(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopeInProgress(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeByType(\Illuminate\Database\Eloquent\Builder $query, string $type): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('type', $type);
    }

    public function scopeNotCancelled(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereNotIn('status', ['cancelled']);
    }
}
