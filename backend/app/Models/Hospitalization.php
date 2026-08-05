<?php

namespace App\Models;

use App\Enums\HospitalizationStatusEnum;
use Illuminate\Database\Eloquent\Model;

class Hospitalization extends Model
{
    protected $fillable = [
        'visit_id',
        'order_item_id',
        'responsible_doctor_id',
        'room',
        'bed',
        'status',
        'admitted_at',
        'discharged_at',
        'notes',
    ];

    public function casts(): array
    {
        return [
            'status' => HospitalizationStatusEnum::class,
            'admitted_at' => 'datetime',
            'discharged_at' => 'datetime',
        ];
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function responsibleDoctor()
    {
        return $this->belongsTo(User::class, 'responsible_doctor_id');
    }
}
