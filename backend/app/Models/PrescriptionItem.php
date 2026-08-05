<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrescriptionItem extends Model
{
    protected $fillable = [
        'prescription_id',
        'medication_id',
        'medication_strength_id',
        'medication_route_id',
        'quantity',
        'dosage',
        'frequency',
        'duration',
        'instructions',
    ];

    public function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    public function medication()
    {
        return $this->belongsTo(Medication::class);
    }

    public function strength()
    {
        return $this->belongsTo(MedicationStrength::class, 'medication_strength_id');
    }

    public function route()
    {
        return $this->belongsTo(MedicationRoute::class, 'medication_route_id');
    }
}
