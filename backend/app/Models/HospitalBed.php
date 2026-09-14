<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalBed extends Model
{
    protected $fillable = ['hospital_room_id', 'code', 'status'];

    public function room()
    {
        return $this->belongsTo(HospitalRoom::class, 'hospital_room_id');
    }

    public function assignments()
    {
        return $this->hasMany(HospitalBedAssignment::class);
    }

    public function activeAssignment()
    {
        return $this->hasOne(HospitalBedAssignment::class)->whereNull('released_at');
    }
}
