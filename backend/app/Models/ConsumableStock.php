<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsumableStock extends Model
{
    protected $fillable = [
        'consumable_id',
        'unit_id',
        'batch_number',
        'expiry_date',
        'quantity_on_hand',
        'unit_cost',
        'unit_price',
        'received_at',
        'notes',
    ];

    public function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'quantity_on_hand' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'received_at' => 'datetime',
        ];
    }

    public function consumable()
    {
        return $this->belongsTo(Consumable::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
