<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrestationUnitPrice extends Model
{
    protected $fillable = [
        'prestation_unit_id',
        'insurance_id',
        'context',
        'price',
        'pbr',
        'coverage_type',
        'coverage_value',
        'requires_prior_authorization',
    ];

    public function prestationUnit()
    {
        return $this->belongsTo(PrestationUnit::class);
    }

    public function insurance()
    {
        return $this->belongsTo(Insurance::class);
    }

    public function billingItems()
    {
        return $this->hasMany(BillingItem::class);
    }
}
