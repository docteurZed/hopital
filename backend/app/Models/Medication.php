<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Medication extends Model
{
    protected $fillable = [
        'medication_brand_id',
        'medication_dci_id',
        'medication_form_id',
        'medication_route_id',
        'code',
        'dose',
        'is_active',
    ];

    public function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $medication): void {
            if (empty($medication->code)) {
                $medication->code = self::generateCode($medication);
            }
        });
    }

    private static function generateCode(self $medication): string
    {
        $prefix = 'DRUG';

        $lastCode = self::query()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('code');

        $nextSequence = 1;

        if ($lastCode) {
            $suffix = Str::afterLast($lastCode, '-');

            if (ctype_digit($suffix)) {
                $nextSequence = (int) $suffix + 1;
            }
        }

        return sprintf('%s-%04d', $prefix, $nextSequence);
    }

    public function prices()
    {
        return $this->hasMany(MedicationPrice::class);
    }

    public function brand()
    {
        return $this->belongsTo(MedicationBrand::class, 'medication_brand_id');
    }

    public function dci()
    {
        return $this->belongsTo(MedicationDci::class, 'medication_dci_id');
    }

    public function form()
    {
        return $this->belongsTo(MedicationForm::class, 'medication_form_id');
    }

    public function route()
    {
        return $this->belongsTo(MedicationRoute::class, 'medication_route_id');
    }

    public function packagings()
    {
        return $this->hasMany(MedicationPackaging::class, 'medication_id');
    }
}
