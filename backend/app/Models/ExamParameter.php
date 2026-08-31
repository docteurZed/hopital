<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamParameter extends Model
{
    protected $fillable = [
        'prestation_id', 'field_key', 'label', 'field_type', 'options', 'unit',
        'reference_min', 'reference_max', 'is_required', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['options' => 'array', 'is_required' => 'boolean', 'reference_min' => 'decimal:3', 'reference_max' => 'decimal:3'];
    }

    public function prestation()
    {
        return $this->belongsTo(Prestation::class);
    }

    public function ranges()
    {
        return $this->hasMany(ExamParameterRange::class)->orderBy('min_age_days');
    }
}