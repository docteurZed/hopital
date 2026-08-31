<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationMedicalInfo extends Model
{
    protected $fillable = [
        'consultation_id',
        'medical_info_id',
        'value',
        'comment',
    ];

    public function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public function consultation()
    {
        return $this->belongsTo(Consultation::class);
    }

    public function medicalInfo()
    {
        return $this->belongsTo(MedicalInfo::class);
    }
}
