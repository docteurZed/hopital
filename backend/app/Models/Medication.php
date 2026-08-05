<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medication extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
    ];

    public function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function categories()
    {
        return $this->belongsToMany(
            MedicationCategory::class,
            'category_medication',
            'medication_id',
            'medication_category_id'
        )->withTimestamps();
    }

    public function strengths()
    {
        return $this->hasMany(MedicationStrength::class);
    }

    public function stocks()
    {
        return $this->hasMany(PharmacyStock::class);
    }

    public function prices()
    {
        return $this->hasMany(MedicationPrice::class);
    }
}
