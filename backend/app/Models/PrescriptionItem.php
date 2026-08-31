<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrescriptionItem extends Model
{
    protected $fillable = [
        'prescription_id',
        'medication_id',
        'medication_name',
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

    public function orderItem()
    {
        return $this->hasOne(OrderItem::class);
    }

}
