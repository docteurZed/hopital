<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CareCatalogProfile extends Model
{
    protected $fillable = [
        'prestation_id',
        'category',
        'default_duration_days',
        'default_frequency',
        'default_schedule_times',
        'default_instructions',
    ];

    protected function casts(): array
    {
        return ['default_schedule_times' => 'array'];
    }

    public function prestation()
    {
        return $this->belongsTo(Prestation::class);
    }
}
