<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Enums\UserGenderEnum;
use App\Enums\UserTitleEnum;
use App\Notifications\CustomResetPassword;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'matricule',
        'first_name',
        'last_name',
        'email',
        'password',
        'gender',
        'title',
        'birth_date',
        'phone',
        'address',
        'profile_photo',
        'specialty',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'gender' => UserGenderEnum::class,
            'title' => UserTitleEnum::class,
            'birth_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (empty($user->matricule)) {
                $user->matricule = self::generateMatricule();
            }
        });

        static::saving(function (self $user): void {
            $user->search_index = self::buildSearchIndex([
                $user->title?->value ?? $user->title,
                $user->first_name,
                $user->last_name,
                $user->email,
                $user->matricule,
                $user->phone,
                $user->address,
                $user->specialty,
                ($user->first_name ?? '') . ($user->last_name ?? ''),
                ($user->last_name ?? '') . ($user->first_name ?? ''),
            ]);
        });
    }

    public function fullName(): string
    {
        $parts = array_values(array_filter([
            $this->title?->value ?? $this->title,
            $this->first_name,
            $this->last_name,
        ], static fn(mixed $part): bool => is_string($part) ? trim($part) !== '' : !empty($part)));

        if ($parts === []) {
            return (string) ($this->email ?? '');
        }

        return trim(implode(' ', array_map(static fn(mixed $part): string => trim((string) $part), $parts)));
    }

    public function initials(): string
    {
        $firstInitial = Str::upper(Str::substr((string) ($this->first_name ?? ''), 0, 1));
        $lastInitial = Str::upper(Str::substr((string) ($this->last_name ?? ''), 0, 1));
        $initials = trim($firstInitial . $lastInitial);

        return $initials !== '' ? $initials : '?';
    }

    public function getFullNameAttribute(): string
    {
        return ucfirst($this->fullName());
    }

    public function getInitialsAttribute(): string
    {
        return $this->initials();
    }

    public function getRoleAttribute(): ?Role
    {
        return $this->roles()->first();
    }

    public function getAllPermissionsAttribute(): Collection
    {
        return $this->getAllPermissions();
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CustomResetPassword($token));
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'user_units')
            ->withPivot('responsibility', 'is_primary')
            ->withTimestamps();
    }

    public function createdVisits()
    {
        return $this->hasMany(Visit::class, 'created_by');
    }

    public function requestedOrders()
    {
        return $this->hasMany(Order::class, 'requested_by');
    }

    public function performedOrderItems()
    {
        return $this->hasMany(OrderItem::class, 'performed_by');
    }

    public function consultations()
    {
        return $this->hasMany(Consultation::class, 'doctor_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'professional_id');
    }

    public function careExecutions()
    {
        return $this->hasMany(CareExecution::class, 'provider_id');
    }

    public function validatedLaboratoryResults()
    {
        return $this->hasMany(LaboratoryResult::class, 'validated_by');
    }

    public function validatedImagingReports()
    {
        return $this->hasMany(ImagingReport::class, 'validated_by');
    }

    public function createdBillings()
    {
        return $this->hasMany(Billing::class, 'created_by');
    }

    public function recordedPayments()
    {
        return $this->hasMany(Payment::class, 'recorded_by');
    }

    public function prescribedPrescriptions()
    {
        return $this->hasMany(Prescription::class, 'prescribed_by');
    }

    public function dispensedDispensations()
    {
        return $this->hasMany(Dispensation::class, 'dispensed_by');
    }

    public static function normalizeSearchValue(string $value): string
    {
        $normalized = Str::lower(Str::ascii($value));

        return (string) preg_replace('/[^a-z0-9]/', '', $normalized);
    }

    public static function buildSearchIndex(array $parts): string
    {
        $normalizedParts = array_filter(array_map(
            fn(mixed $part) => self::normalizeSearchValue((string) ($part ?? '')),
            $parts,
        ));

        return implode(' ', array_unique($normalizedParts));
    }

    private static function generateMatricule(): string
    {
        $latestMatricule = self::query()
            ->where('matricule', 'like', 'STAFF-%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('matricule');

        $nextNumber = 1;
        if ($latestMatricule) {
            $suffix = Str::afterLast($latestMatricule, '-');
            if (ctype_digit($suffix)) {
                $nextNumber = (int) $suffix + 1;
            }
        }

        return sprintf('STAFF-%04d', $nextNumber);
    }
}
