<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsumableIssuanceItem extends Model
{
    protected $fillable = [
        'consumable_issuance_id',
        'consumable_stock_id',
        'quantity',
        'unit_price',
    ];

    public function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
        ];
    }

    public function issuance()
    {
        return $this->belongsTo(ConsumableIssuance::class, 'consumable_issuance_id');
    }

    public function stock()
    {
        return $this->belongsTo(ConsumableStock::class, 'consumable_stock_id');
    }
}
