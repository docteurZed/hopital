<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VitalSignDefinition extends Model
{
    protected $fillable = [
        'code',
        'name',
        'unit',
        'value_type',
        'description',
        'is_active',
        'display_order',
    ];

    public function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function referenceRanges()
    {
        return $this->hasMany(VitalSignReferenceRange::class)->orderBy('age_min_months');
    }
}
