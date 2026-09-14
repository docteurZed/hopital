<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentResource extends Model
{
    protected $fillable = ['unit_id', 'name', 'resource_type', 'is_active', 'description'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
