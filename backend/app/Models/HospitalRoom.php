<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalRoom extends Model
{
    protected $fillable = ['unit_id', 'code', 'name', 'room_type', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function beds()
    {
        return $this->hasMany(HospitalBed::class);
    }
}
