<?php

namespace App\Models;

use App\Enums\UnitTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Unit extends Model
{
    protected $fillable = [
        'matricule',
        'name',
        'code',
        'type',
        'description',
        'color',
        'icon',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => UnitTypeEnum::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $unit): void {
            if (empty($unit->matricule)) {
                $unit->matricule = self::generateMatricule($unit);
            }
        });
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_units')
            ->withPivot('responsibility', 'is_primary')
            ->withTimestamps();
    }

    private static function generateMatricule(self $unit): string
    {
        $type = $unit->type instanceof UnitTypeEnum
            ? $unit->type
            : UnitTypeEnum::from($unit->type);

        $prefix = match ($type) {
            UnitTypeEnum::CLINIC => 'CLI',
            UnitTypeEnum::MEDICO_TECHNIQUE => 'MT',
            UnitTypeEnum::ADMIN => 'ADM',
        };

        $slug = Str::upper(Str::slug($unit->name ?? 'unit', ''));
        $code = substr($slug, 0, 4) ?: 'UNIT';

        $lastMatricule = self::query()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('matricule');

        $nextSequence = 1;

        if ($lastMatricule) {
            $suffix = Str::afterLast($lastMatricule, '-');

            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        return sprintf('%s-%s-%04d', $prefix, $code, $nextSequence);
    }

    public function prestations()
    {
        return $this->belongsToMany(Prestation::class, 'prestation_units')
            ->withPivot('validity')
            ->withTimestamps();
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function clinicalFormTemplates()
    {
        return $this->hasMany(ClinicalFormTemplate::class);
    }

    public function hospitalRooms()
    {
        return $this->hasMany(HospitalRoom::class);
    }

    public function appointmentResources()
    {
        return $this->hasMany(AppointmentResource::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
