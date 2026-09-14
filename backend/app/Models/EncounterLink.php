<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EncounterLink extends Model
{
    protected $fillable = [
        'source_encounter_id',
        'target_encounter_id',
        'link_type',
        'reason',
    ];

    /**
     * Encounter source (celui qui dirige vers un autre)
     */
    public function sourceEncounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class, 'source_encounter_id');
    }

    /**
     * Encounter cible (celui vers lequel on est orienté)
     */
    public function targetEncounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class, 'target_encounter_id');
    }

    public function scopeFollowUps(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('link_type', 'follow_up');
    }

    public function scopeReferrals(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('link_type', 'referral');
    }
}
