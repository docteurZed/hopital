<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrestationUnit extends Model
{
    protected $fillable = [
        'prestation_id',
        'unit_id',
        'validity',
    ];

    public function prestation()
    {
        return $this->belongsTo(Prestation::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function prices()
    {
        return $this->hasMany(PrestationUnitPrice::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
