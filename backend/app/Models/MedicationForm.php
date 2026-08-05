<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationForm extends Model
{
    protected $fillable = [
        'name',
        'code',
    ];

    public function strengths()
    {
        return $this->hasMany(MedicationStrength::class);
    }
}
