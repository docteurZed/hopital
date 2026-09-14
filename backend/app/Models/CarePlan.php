<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarePlan extends Model
{
    protected $fillable = ['visit_id', 'encounter_id', 'order_item_id', 'prescribed_by', 'medication_id', 'medication_source', 'medication_name', 'title', 'frequency', 'instructions', 'status'];

    public function visit() { return $this->belongsTo(Visit::class); }
    public function encounter() { return $this->belongsTo(Encounter::class); }
    public function orderItem() { return $this->belongsTo(OrderItem::class); }
    public function prescriber() { return $this->belongsTo(User::class, 'prescribed_by'); }
    public function medication() { return $this->belongsTo(Medication::class); }
    public function occurrences() { return $this->hasMany(CarePlanOccurrence::class)->orderBy('scheduled_at'); }
}