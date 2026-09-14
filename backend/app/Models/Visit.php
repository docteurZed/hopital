<?php

namespace App\Models;

use App\Enums\VisitStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Visit extends Model
{
    protected $fillable = [
        'patient_id',
        'encounter_id',
        'reference',
        'status',
        'arrival_at',
        'closed_at',
        'clinical_closed_at',
        'administrative_closed_at',
        'financial_closed_at',
        'created_by',
        'notes',
    ];
    public function casts(): array
    {
        return [
            'status' => VisitStatusEnum::class,
            'arrival_at' => 'datetime',
            'closed_at' => 'datetime',
            'clinical_closed_at' => 'datetime',
            'administrative_closed_at' => 'datetime',
            'financial_closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $visit): void {
            if (empty($visit->reference)) {
                $visit->reference = self::generateReference();
            }
        });
    }

    protected static function generateReference(): string
    {
        $year = now()->format('Y');
        $last = self::query()
            ->where('reference', 'like', "ADM-{$year}-%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('reference');

        $next = 1;
        if ($last) {
            $suffix = Str::afterLast($last, '-');
            if (ctype_digit($suffix)) {
                $next = (int) $suffix + 1;
            }
        }

        return sprintf('ADM-%s-%04d', $year, $next);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function encounter()
    {
        return $this->belongsTo(Encounter::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }

    public function billings()
    {
        return $this->hasMany(Billing::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function laboratorySpecimens()
    {
        return $this->hasMany(LaboratorySpecimen::class);
    }

    public function hospitalizations()
    {
        return $this->hasMany(Hospitalization::class);
    }
}

