<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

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

    protected static function booted(): void
    {
        static::saving(function (self $stock): void {
            foreach (['quantity_on_hand', 'unit_cost', 'unit_price'] as $attribute) {
                if ((float) ($stock->{$attribute} ?? 0) < 0) {
                    throw ValidationException::withMessages([$attribute => ['Le stock et ses montants ne peuvent pas être négatifs.']]);
                }
            }
        });
    }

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
