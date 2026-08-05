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
        'is_abnormal',
        'comment',
    ];

    public function casts(): array
    {
        return [
            'is_abnormal' => 'boolean',
        ];
    }

    public function laboratoryResult()
    {
        return $this->belongsTo(LaboratoryResult::class);
    }
}
