<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaboratoryResultItem extends Model
{
    protected $fillable = [
        'laboratory_result_id',
        'analyte_name',
        'value',
        'unit',
        'normal_range',
        'reference_min',
        'reference_max',
        'reference_text',
        'is_abnormal',
        'comment',
    ];

    public function casts(): array
    {
        return [
            'is_abnormal' => 'boolean',
            'reference_min' => 'decimal:4',
            'reference_max' => 'decimal:4',
        ];
    }

    public function laboratoryResult()
    {
        return $this->belongsTo(LaboratoryResult::class);
    }
}
