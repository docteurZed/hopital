<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyStock extends Model
{
    protected $fillable = [
        'unit_id',
        'medication_id',
        'medication_strength_id',
        'quantity_on_hand',
        'reorder_level',
    ];

    public function casts(): array
    {
        return [
            'quantity_on_hand' => 'decimal:2',
            'reorder_level' => 'decimal:2',
        ];
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function medication()
    {
        return $this->belongsTo(Medication::class);
    }

    public function medicationStrength()
    {
        return $this->belongsTo(MedicationStrength::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
