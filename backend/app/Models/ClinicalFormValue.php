<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicalFormValue extends Model
{
    protected $fillable = [
        'consultation_id',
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

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(ClinicalFormField::class, 'clinical_form_field_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ClinicalFormValueRevision::class)->orderBy('changed_at');
    }
}
