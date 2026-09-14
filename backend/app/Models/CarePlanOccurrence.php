<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarePlanOccurrence extends Model
{
    protected $fillable = ['care_plan_id', 'care_execution_id', 'scheduled_at', 'time_label', 'status', 'dose', 'instructions'];

    protected function casts(): array { return ['scheduled_at' => 'datetime']; }

    public function carePlan() { return $this->belongsTo(CarePlan::class); }
    public function careExecution() { return $this->belongsTo(CareExecution::class); }
}