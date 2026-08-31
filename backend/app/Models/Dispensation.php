<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dispensation extends Model
{
    protected $fillable = [
        'prescription_id',
        'visit_id',
        'dispensed_by',
        'dispensed_at',
        'notes',
    ];

    public function casts(): array
    {
        return [
            'dispensed_at' => 'datetime',
        ];
    }

    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function dispenser()
    {
        return $this->belongsTo(User::class, 'dispensed_by');
    }

    public function items()
    {
        return $this->hasMany(DispensationItem::class);
    }
}
