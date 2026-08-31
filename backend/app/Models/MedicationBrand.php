<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationBrand extends Model
{
    protected $fillable = [
        'name',
    ];

    public function medications()
    {
        return $this->hasMany(Medication::class);
    }
}
