<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalBedAssignment extends Model
{
    protected $fillable = ['hospitalization_id', 'hospital_bed_id', 'assigned_at', 'released_at', 'assigned_by', 'released_by', 'notes'];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'released_at' => 'datetime'];
    }

    public function hospitalization()
    {
        return $this->belongsTo(Hospitalization::class);
    }

    public function bed()
    {
        return $this->belongsTo(HospitalBed::class, 'hospital_bed_id');
    }
}
