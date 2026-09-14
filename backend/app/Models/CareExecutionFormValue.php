<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareExecutionFormValue extends Model
{
    protected $fillable = [
        'care_execution_id',
        'clinical_form_field_id',
        'value_text',
        'value_decimal',
        'value_boolean',
        'value_date',
        'value_time',
        'value_json',
    ];

    protected function casts(): array
    {
        return [
            'value_decimal' => 'decimal:4',
            'value_boolean' => 'boolean',
            'value_date' => 'date',
            'value_time' => 'datetime:H:i:s',
            'value_json' => 'array',
        ];
    }

    public function careExecution(): BelongsTo
    {
        return $this->belongsTo(CareExecution::class);
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(ClinicalFormField::class, 'clinical_form_field_id');
    }

}
