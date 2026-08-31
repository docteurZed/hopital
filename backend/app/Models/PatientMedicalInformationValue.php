<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientMedicalInformationValue extends Model
{
    protected $fillable = [
        'patient_id',
        'medical_information_definition_id',
        'value',
        'comment',
        'recorded_at',
        'recorded_by',
    ];

    public function casts(): array
    {
        return [
            'value' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function definition()
    {
        return $this->belongsTo(MedicalInfo::class, 'medical_information_definition_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
