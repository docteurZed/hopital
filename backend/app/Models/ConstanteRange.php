<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConstanteRange extends Model
{
    protected $fillable = [
        'constante_id',
        'gender',
        'period',
        'min_age_days',
        'max_age_days',
        'reference_type',
        'reference_value',
        'reference_min',
        'reference_max'
    ];

    protected $casts = [
        'min_age_days' => 'integer',
        'max_age_days' => 'integer',
        'reference_min' => 'decimal:2',
        'reference_max' => 'decimal:2',
        'reference_value' => 'decimal:2',
    ];

    public function constante()
    {
        return $this->belongsTo(Constante::class);
    }
}
