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
        'estimated_age',
        'phone',
        'email',
        'address',
        'profession',
        'marital_status',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relationship',
        'insurance_id',
        'insurance_number',
        'blood_group',
        'rhesus',
    ];

    protected $appends = [
        'initials',
        'full_name',
    ];

    public function casts(): array
    {
        return [
            'birth_date' => 'date',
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
        ], static fn (mixed $part): bool => is_string($part) && trim($part) !== ''));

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

    public function insurance()
    {
        return $this->belongsTo(Insurance::class);
    }
}
