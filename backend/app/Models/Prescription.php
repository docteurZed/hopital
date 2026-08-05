<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prescription extends Model
{
    protected $fillable = [
        'visit_id',
        'order_id',
        'prescribed_by',
        'prescribed_at',
        'notes',
    ];

    public function casts(): array
    {
        return [
            'prescribed_at' => 'datetime',
        ];
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function prescriber()
    {
        return $this->belongsTo(User::class, 'prescribed_by');
    }

    public function items()
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public function dispensations()
    {
        return $this->hasMany(Dispensation::class);
    }
}
