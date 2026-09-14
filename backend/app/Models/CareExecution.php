<?php

namespace App\Models;

use App\Enums\CareExecutionStatusEnum;
use Illuminate\Database\Eloquent\Model;

class CareExecution extends Model
{
    protected $fillable = [
        'order_item_id',
        'clinical_form_template_id',
        'provider_id',
        'status',
        'planned_at',
        'started_at',
        'completed_at',
        'details',
        'patient_complaint',
        'dose',
        'has_incident',
        'incident_notes',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    public function casts(): array
    {
        return [
            'status' => CareExecutionStatusEnum::class,
            'planned_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'has_incident' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function clinicalFormTemplate()
    {
        return $this->belongsTo(ClinicalFormTemplate::class);
    }

    public function clinicalValues()
    {
        return $this->hasMany(CareExecutionFormValue::class);
    }

    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
