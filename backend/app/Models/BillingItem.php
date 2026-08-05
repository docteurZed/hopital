<?php

namespace App\Models;

use App\Enums\BillingStatusEnum;
use Illuminate\Database\Eloquent\Model;

class BillingItem extends Model
{
    protected $fillable = [
        'billing_id',
        'order_item_id',
        'prestation_unit_price_id',
        'quantity',
        'unit_price',
        'gross_amount',
        'insurance_id',
        'insurance_rate',
        'insurance_amount',
        'patient_amount',
        'status',
    ];

    public function casts(): array
    {
        return [
            'status' => BillingStatusEnum::class,
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'insurance_rate' => 'decimal:2',
            'insurance_amount' => 'decimal:2',
            'patient_amount' => 'decimal:2',
        ];
    }

    public function billing()
    {
        return $this->belongsTo(Billing::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function prestationUnitPrice()
    {
        return $this->belongsTo(PrestationUnitPrice::class);
    }

    public function insurance()
    {
        return $this->belongsTo(Insurance::class);
    }

    public function paymentAllocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
