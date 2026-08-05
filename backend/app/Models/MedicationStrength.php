<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationStrength extends Model
{
    protected $fillable = [
        'medication_id',
        'medication_form_id',
        'strength',
    ];

    public function medication()
    {
        return $this->belongsTo(Medication::class);
    }

    public function form()
    {
        return $this->belongsTo(MedicationForm::class, 'medication_form_id');
    }

    public function stocks()
    {
        return $this->hasMany(PharmacyStock::class);
    }
}
