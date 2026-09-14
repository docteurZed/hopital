<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = ['pharmacy_stock_id', 'consumable_stock_id', 'movement_type', 'quantity', 'quantity_before', 'quantity_after', 'reference_type', 'reference_id', 'reason', 'recorded_by', 'occurred_at'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'quantity_before' => 'decimal:2', 'quantity_after' => 'decimal:2', 'occurred_at' => 'datetime'];
    }

    public function pharmacyStock() { return $this->belongsTo(PharmacyStock::class); }
    public function consumableStock() { return $this->belongsTo(ConsumableStock::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
}
