<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationCategory extends Model
{
    protected $fillable = [
        'name',
        'parent_id',
    ];

    public function parent()
    {
        return $this->belongsTo(MedicationCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(MedicationCategory::class, 'parent_id');
    }

    public function dcis()
    {
        return $this->hasMany(MedicationDci::class, 'medication_category_id');
    }

    public function medications()
    {
        return $this->belongsToMany(
            Medication::class,
            'category_medication',
            'medication_category_id',
            'medication_id'
        )->withTimestamps();
    }
}
