<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consultation extends Model
{
    protected $fillable = [
        'order_item_id',
        'doctor_id',
        'chief_complaint',
        'history',
        'physical_exam',
        'diagnosis',
        'treatment_plan',
    ];

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function constantes()
    {
        return $this->hasMany(ConsultationConstante::class);
    }

    public function medicalInfos()
    {
        return $this->hasMany(ConsultationMedicalInfo::class);
    }
}
