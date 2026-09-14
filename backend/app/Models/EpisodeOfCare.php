<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EpisodeOfCare extends Model
{
    protected $table = 'episodes_of_care';

    protected $fillable = [
        'patient_id',
        'status',
        'reason',
        'notes',
        'opened_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * L'épisode appartient à un patient
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Un épisode contient plusieurs encounters
     */
    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class, 'episode_of_care_id');
    }

    /**
     * Encounters actifs (non annulés)
     */
    public function activeEncounters(): HasMany
    {
        return $this->encounters()->whereNotIn('status', ['cancelled']);
    }

    /**
     * Scopes
     */
    public function scopeOpen(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'open')->whereNull('closed_at');
    }

    public function scopeClosed(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'closed')->whereNotNull('closed_at');
    }
}
