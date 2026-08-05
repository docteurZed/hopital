<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationConstante extends Model
{
    protected $fillable = [
        'consultation_id',
        'constante_id',
        'value',
        'unit',
        'normality_status',
        'comment',
    ];

    public function consultation()
    {
        return $this->belongsTo(Consultation::class);
    }

    public function constante()
    {
        return $this->belongsTo(Constante::class);
    }
}
