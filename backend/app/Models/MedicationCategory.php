<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationCategory extends Model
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
