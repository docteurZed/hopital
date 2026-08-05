<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Insurance extends Model
{
    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'address',
        'logo',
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
        static::creating(function (self $insurance): void {
            if (empty($insurance->code)) {
                $insurance->code = self::generateCode($insurance);
            }
        });
    }

    private static function generateCode(self $insurance): string
    {
        $prefix = "ASSUR";

        $lastCode = self::query()
            ->where('code', 'like', "{$prefix}-%")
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

    public function prestationUnitPrices()
    {
        return $this->hasMany(PrestationUnitPrice::class);
    }

    public function patients()
    {
        return $this->belongsToMany(
            Patient::class,
            'insurance_patients',
            'insurance_id',
            'patient_id'
        )
            ->withPivot([
                'reference',
                'is_primary',
                'is_active',
                'valid_from',
                'valid_until',
            ])
            ->withTimestamps();
    }
}
