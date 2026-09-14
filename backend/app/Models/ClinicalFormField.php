<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicalFormField extends Model
{
    protected $fillable = [
        'clinical_form_section_id',
        'field_key',
        'label',
        'field_type',
        'unit',
        'options',
        'is_required',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ClinicalFormSection::class, 'clinical_form_section_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(ClinicalFormValue::class);
    }
}
