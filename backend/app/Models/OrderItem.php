<?php

namespace App\Models;

use App\Enums\BillingStatusEnum;
use App\Enums\OrderItemWorkflowStatusEnum;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'encounter_id',
        'prestation_unit_id',
        'prescription_item_id',
        'workflow_status',
        'billing_status',
        'performed_by',
        'performed_at',
        'cancelled_at',
        'notes',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $orderItem): void {
            if (!$orderItem->isDirty('workflow_status')) {
                return;
            }

            $from = $orderItem->getOriginal('workflow_status');
            $to = $orderItem->getAttribute('workflow_status');
            $from = $from instanceof OrderItemWorkflowStatusEnum ? $from->value : (string) $from;
            $to = $to instanceof OrderItemWorkflowStatusEnum ? $to->value : (string) $to;

            app('App\\Services\\Admin\\OrderItemWorkflowService')->assertTransition($from, $to);
        });
    }

    public function casts(): array
    {
        return [
            'workflow_status' => OrderItemWorkflowStatusEnum::class,
            'billing_status' => BillingStatusEnum::class,
            'performed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function encounter()
    {
        return $this->belongsTo(Encounter::class);
    }

    public function prestationUnit()
    {
        return $this->belongsTo(PrestationUnit::class);
    }

    public function prescriptionItem()
    {
        return $this->belongsTo(PrescriptionItem::class);
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function consultation()
    {
        return $this->hasOne(Consultation::class);
    }

    public function carePlan()
    {
        return $this->hasOne(CarePlan::class);
    }

    public function laboratoryResult()
    {
        return $this->hasOne(LaboratoryResult::class);
    }

    public function imagingReport()
    {
        return $this->hasOne(ImagingReport::class);
    }

    public function careExecution()
    {
        return $this->hasOne(CareExecution::class);
    }

    public function hospitalization()
    {
        return $this->hasOne(Hospitalization::class);
    }

    public function laboratorySpecimens()
    {
        return $this->belongsToMany(
            LaboratorySpecimen::class,
            'laboratory_specimen_items',
            'order_item_id',
            'laboratory_specimen_id'
        )->withTimestamps();
    }

    public function billingItems()
    {
        return $this->hasMany(BillingItem::class);
    }
}

