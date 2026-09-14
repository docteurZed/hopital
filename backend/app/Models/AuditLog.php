<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditLog extends Model
{
    protected $fillable = [
        'actor_id',
        'patient_id',
        'visit_id',
        'unit_id',
        'event',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Les journaux d’audit sont immuables.'));
        static::deleting(fn () => throw new LogicException('Les journaux d’audit sont immuables.'));
    }

    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
    public function patient() { return $this->belongsTo(Patient::class); }
    public function visit() { return $this->belongsTo(Visit::class); }
    public function unit() { return $this->belongsTo(Unit::class); }
}