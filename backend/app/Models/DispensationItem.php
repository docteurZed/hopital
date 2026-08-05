<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DispensationItem extends Model
{
    protected $fillable = [
        'dispensation_id',
        'prescription_item_id',
        'pharmacy_stock_id',
        'quantity_dispensed',
    ];

    public function casts(): array
    {
        return [
            'quantity_dispensed' => 'decimal:2',
        ];
    }

    public function dispensation()
    {
        return $this->belongsTo(Dispensation::class);
    }

    public function prescriptionItem()
    {
        return $this->belongsTo(PrescriptionItem::class);
    }

    public function pharmacyStock()
    {
        return $this->belongsTo(PharmacyStock::class);
    }
}
