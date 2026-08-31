<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamParameterRange extends Model
{
    protected $fillable = [
        'exam_parameter_id', 'gender', 'min_age_days', 'max_age_days',
        'reference_min', 'reference_max', 'reference_text',
    ];

    protected function casts(): array
    {
        return [
            'reference_min' => 'decimal:3',
            'reference_max' => 'decimal:3',
        ];
    }

    public function parameter()
    {
        return $this->belongsTo(ExamParameter::class, 'exam_parameter_id');
    }
}