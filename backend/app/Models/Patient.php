<?php

namespace App\Models;

use App\Enums\MaritalStatusEnum;
use App\Enums\UserGenderEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Patient extends Model
{
    protected $fillable = [
        'reference',
        'gender',
        'first_name',
        'last_name',
        'birth_date',
        'uncertain_birth_date',
        'estimated_age',
        'phone',
        'email',
        'address',
        'profession',
        'marital_status',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relationship',
    ];

    protected $appends = [
        'initials',
        'full_name',
    ];

    public function casts(): array
    {
        return [
            'birth_date' => 'date',
            'uncertain_birth_date' => 'boolean',
            'marital_status' => MaritalStatusEnum::class,
            'gender' => UserGenderEnum::class,
        ];
    }

    public static function booted(): void
    {
        static::creating(function (self $patient): void {
            if (empty($patient->reference)) {
                $patient->reference = $patient->generateReference();
            }
        });
    }

    public function getInitialsAttribute(): string
    {
        $firstInitial = Str::upper(Str::substr((string) ($this->first_name ?? ''), 0, 1));
        $lastInitial = Str::upper(Str::substr((string) ($this->last_name ?? ''), 0, 1));
        $initials = trim($firstInitial . $lastInitial);

        return $initials !== '' ? $initials : 'XX';
    }

    public function getFullNameAttribute(): string
    {
        $parts = array_values(array_filter([
            $this->first_name,
            $this->last_name,
        ], static fn(mixed $part): bool => is_string($part) && trim($part) !== ''));

        if ($parts === []) {
            return (string) ($this->email ?? '');
        }

        return Str::upper(trim(implode(' ', $parts)));
    }

    protected function generateReference(): string
    {
        $year = (int) now()->format('Y');
        $prefix = "PAT-%-{$year}-%";

        $lastReference = static::query()
            ->where('reference', 'like', $prefix)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('reference');

        $nextNumber = 1;

        if ($lastReference) {
            $suffix = Str::afterLast($lastReference, '-');

            if (ctype_digit($suffix)) {
                $nextNumber = (int) $suffix + 1;
            }
        }

        return sprintf('PAT-%s-%d-%04d', $this->initials, $year, $nextNumber);
    }

    public function insurances()
    {
        return $this->belongsToMany(
            Insurance::class,
            'insurance_patients',
            'patient_id',
            'insurance_id'
        )
            ->withPivot(
                'reference',
                'is_primary',
                'is_active',
                'valid_from',
                'valid_until'
            )
            ->withTimestamps();
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function orders()
    {
        return $this->hasManyThrough(Order::class, Visit::class);
    }

    public function billings()
    {
        return $this->hasManyThrough(Billing::class, Visit::class);
    }

    public function payments()
    {
        return $this->hasManyThrough(Payment::class, Visit::class);
    }

    public function prescriptions()
    {
        return $this->hasManyThrough(Prescription::class, Visit::class);
    }

    public function medicalInformationValues()
    {
        return $this->hasMany(PatientMedicalInformationValue::class);
    }

    public function hospitalizations()
    {
        return $this->hasManyThrough(Hospitalization::class, Visit::class);
    }

    public function episodes()
    {
        return $this->hasMany(EpisodeOfCare::class);
    }

    public function encounters()
    {
        return $this->hasMany(Encounter::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalDocuments()
    {
        return $this->hasMany(MedicalDocument::class);
    }
}
