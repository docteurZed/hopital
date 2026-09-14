<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalFormValueRevision extends Model
{
    protected $fillable = [
        'clinical_form_value_id',
        'action',
        'value_text',
        'value_decimal',
        'value_boolean',
        'value_date',
        'value_time',
        'value_json',
        'changed_by',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'value_boolean' => 'boolean',
            'value_date' => 'date',
            'value_time' => 'datetime:H:i:s',
            'value_json' => 'array',
            'changed_at' => 'datetime',
        ];
    }

    public function value(): BelongsTo
    {
        return $this->belongsTo(ClinicalFormValue::class, 'clinical_form_value_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
