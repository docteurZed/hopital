<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationPackaging extends Model
{
    protected $fillable = [
        'name',
        'medication_id',
        'type',
        'quantity',
        'unit',
    ];

    public function medication()
    {
        return $this->belongsTo(Medication::class, 'medication_id');
    }

    public function prices()
    {
        return $this->hasMany(MedicationPrice::class);
    }
}
