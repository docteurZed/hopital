<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationPrice extends Model
{
    protected $fillable = [
        'medication_id',
        'medication_packaging_id',
        'insurance_id',
        'price',
        'pbr',
        'coverage_type',
        'coverage_value',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'pbr' => 'decimal:2',
            'coverage_value' => 'decimal:2',
        ];
    }

    public function medication()
    {
        return $this->belongsTo(Medication::class);
    }

    public function packaging()
    {
        return $this->belongsTo(MedicationPackaging::class, 'medication_packaging_id');
    }

    public function insurance()
    {
        return $this->belongsTo(Insurance::class);
    }
}
