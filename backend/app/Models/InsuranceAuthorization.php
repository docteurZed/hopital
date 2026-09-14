<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class InsuranceAuthorization extends Model
{
    protected $fillable = ['insurance_id', 'patient_id', 'visit_id', 'encounter_id', 'reference', 'status', 'requested_amount', 'approved_amount', 'consumed_amount', 'valid_from', 'valid_until', 'notes', 'requested_by', 'approved_by', 'approved_at'];

    protected function casts(): array { return ['requested_amount' => 'decimal:2', 'approved_amount' => 'decimal:2', 'consumed_amount' => 'decimal:2', 'valid_from' => 'date', 'valid_until' => 'date', 'approved_at' => 'datetime']; }

    protected static function booted(): void { static::creating(function (self $authorization): void { $authorization->reference ??= 'PA-' . now()->format('Y') . '-' . Str::upper(Str::random(8)); }); }

    public function insurance() { return $this->belongsTo(Insurance::class); }
    public function patient() { return $this->belongsTo(Patient::class); }
    public function visit() { return $this->belongsTo(Visit::class); }
    public function encounter() { return $this->belongsTo(Encounter::class); }
}