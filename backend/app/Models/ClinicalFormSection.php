<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicalFormSection extends Model
{
    protected $fillable = [
        'clinical_form_template_id',
        'label',
        'description',
        'sort_order',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(ClinicalFormTemplate::class, 'clinical_form_template_id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(ClinicalFormField::class)->orderBy('sort_order');
    }
}
