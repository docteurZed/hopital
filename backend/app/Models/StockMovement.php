<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'pharmacy_stock_id',
        'movement_type',
        'quantity',
        'reference',
        'reason',
        'performed_by',
    ];

    public function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    public function stock()
    {
        return $this->belongsTo(PharmacyStock::class, 'pharmacy_stock_id');
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
