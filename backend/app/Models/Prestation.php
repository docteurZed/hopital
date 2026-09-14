<?php

namespace App\Models;

use App\Enums\ModuleTypeEnum;
use App\Enums\PrestationTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Models\PrestationUnit;

class Prestation extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'module_type',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PrestationTypeEnum::class,
            'module_type' => ModuleTypeEnum::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $prestation): void {
            if (empty($prestation->code)) {
                $prestation->code = self::generateCode($prestation);
            }
        });
    }

    private static function generateCode(self $prestation): string
    {
        $type = $prestation->type instanceof PrestationTypeEnum
            ? $prestation->type
            : PrestationTypeEnum::from($prestation->type);

        $prefix = $type->prefix();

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

    public function units()
    {
        return $this->belongsToMany(Unit::class, 'prestation_units')
            ->withPivot('validity')
            ->withTimestamps();
    }

    public function prestationUnits()
    {
        return $this->hasMany(PrestationUnit::class);
    }

    public function examParameters()
    {
        return $this->hasMany(ExamParameter::class)->orderBy('sort_order');
    }

    public function careCatalogProfile()
    {
        return $this->hasOne(CareCatalogProfile::class);
    }

    public function hasAnyPrice(): bool
    {
        return $this->prestationUnits()->whereHas('prices')->exists();
    }

}
