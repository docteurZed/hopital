<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsurancePatient extends Model
{
    protected $fillable = [
        'insurance_id',
        'patient_id',
        'reference',
        'is_primary',
        'is_active',
        'valid_from',
        'valid_until',
    ];

    public function insurance()
    {
        return $this->belongsTo(Insurance::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
