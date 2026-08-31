<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationDci extends Model
{
    protected $fillable = [
        'name',
        'medication_category_id',
    ];

    public function category()
    {
        return $this->belongsTo(MedicationCategory::class, 'medication_category_id');
    }

    public function medications()
    {
        return $this->hasMany(Medication::class);
    }
}
