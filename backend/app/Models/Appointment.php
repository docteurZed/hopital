<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'patient_id', 'unit_id', 'professional_id', 'appointment_resource_id',
        'prestation_unit_id', 'order_id', 'origin_encounter_id', 'encounter_id',
        'type', 'status', 'start_at', 'end_at', 'source', 'reason', 'notes',
        'checked_in_at', 'checked_in_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime', 'end_at' => 'datetime', 'checked_in_at' => 'datetime', 'cancelled_at' => 'datetime',
        ];
    }

    public function patient() { return $this->belongsTo(Patient::class); }
    public function unit() { return $this->belongsTo(Unit::class); }
    public function professional() { return $this->belongsTo(User::class, 'professional_id'); }
    public function resource() { return $this->belongsTo(AppointmentResource::class, 'appointment_resource_id'); }
    public function prestationUnit() { return $this->belongsTo(PrestationUnit::class); }
    public function order() { return $this->belongsTo(Order::class); }
    public function originEncounter() { return $this->belongsTo(Encounter::class, 'origin_encounter_id'); }
    public function encounter() { return $this->belongsTo(Encounter::class); }
    public function checkedInBy() { return $this->belongsTo(User::class, 'checked_in_by'); }
    public function cancelledBy() { return $this->belongsTo(User::class, 'cancelled_by'); }
}
