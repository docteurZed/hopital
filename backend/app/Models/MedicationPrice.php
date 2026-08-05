<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationPrice extends Model
{
    protected $fillable = [
        'medication_id',
        'medication_strength_id',
        'unit_id',
        'purchase_price',
        'selling_price',
        'insurance_price',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'insurance_price' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function medication()
    {
        return $this->belongsTo(Medication::class);
    }

    public function strength()
    {
        return $this->belongsTo(MedicationStrength::class, 'medication_strength_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
