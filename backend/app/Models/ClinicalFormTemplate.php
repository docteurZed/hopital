<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicalFormTemplate extends Model
{
    protected $fillable = [
        'unit_id',
        'prestation_unit_id',
        'module_type',
        'name',
        'status',
        'description',
        'created_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'module_type' => \App\Enums\ModuleTypeEnum::class,
            'published_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ClinicalFormSection::class)->orderBy('sort_order');
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    public function scopePublished(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'published');
    }
}
