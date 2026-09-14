<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'encounter_id' => $this->encounter_id,
            'prestation_unit_id' => $this->prestation_unit_id,
            'prescription_item_id' => $this->prescription_item_id,
            'workflow_status' => $this->workflow_status?->value ?? $this->workflow_status,
            'billing_status' => $this->billing_status !== null && $this->billing_status instanceof \BackedEnum ? $this->billing_status->value : ($this->billing_status ?? null),
            'performed_by' => $this->performed_by,
            'performed_at' => $this->performed_at,
            'cancelled_at' => $this->cancelled_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'notes' => $this->notes,
            'consultation' => $this->whenLoaded('consultation', fn () => new ConsultationResourceV2(
                $this->consultation,
                $this->consultation->getAttribute('abnormal_flags') ?? [],
            )),
            'care_execution' => $this->whenLoaded('careExecution', fn () => new CareExecutionResource($this->careExecution)),
            'imaging_report' => $this->whenLoaded('imagingReport', fn () => new ImagingReportResource($this->imagingReport)),
            'laboratory_result' => $this->whenLoaded('laboratoryResult', fn () => new LaboratoryResultResource($this->laboratoryResult)),
            'laboratory_specimens' => $this->whenLoaded('laboratorySpecimens', fn () => $this->laboratorySpecimens->sortByDesc('id')->values()->map(fn ($specimen) => [
                'id' => $specimen->id,
                'reference' => $specimen->reference,
                'type' => $specimen->type,
                'container' => $specimen->container,
                'status' => $specimen->status?->value ?? $specimen->status,
            ])),
            'hospitalization' => $this->whenLoaded('hospitalization', fn () => [
                'id' => $this->hospitalization?->id, 'room' => $this->hospitalization?->room, 'bed' => $this->hospitalization?->bed,
                    'hospital_bed_id' => $this->hospitalization?->hospital_bed_id,
                    'hospital_bed' => $this->hospitalization?->relationLoaded('hospitalBed') ? [
                        'id' => $this->hospitalization?->hospitalBed?->id,
                        'code' => $this->hospitalization?->hospitalBed?->code,
                        'room' => $this->hospitalization?->hospitalBed?->room?->code,
                    ] : null,
                'status' => $this->hospitalization?->status?->value ?? $this->hospitalization?->status,
                'notes' => $this->hospitalization?->notes, 'admitted_at' => $this->hospitalization?->admitted_at,
                'discharged_at' => $this->hospitalization?->discharged_at,
                'responsible_doctor' => $this->hospitalization?->relationLoaded('responsibleDoctor') ? ['full_name' => $this->hospitalization?->responsibleDoctor?->full_name] : null,
            ]),
            'prestation_unit' => $this->whenLoaded('prestationUnit', fn () => [
                'id' => $this->prestationUnit?->id,
                'has_price' => $this->prestationUnit?->relationLoaded('prices')
                    ? $this->prestationUnit->prices->isNotEmpty()
                    : null,
                'prestation' => [
                    'id' => $this->prestationUnit?->prestation?->id,
                    'name' => $this->prestationUnit?->prestation?->name,
                    'type' => $this->prestationUnit?->prestation?->type?->value ?? $this->prestationUnit?->prestation?->type,
                    'module_type' => $this->prestationUnit?->prestation?->module_type?->value ?? $this->prestationUnit?->prestation?->module_type,
                    'exam_parameters' => $this->prestationUnit?->prestation?->relationLoaded('examParameters')
                        ? ExamParameterResource::collection($this->prestationUnit->prestation->examParameters)
                        : [],
                    'care_catalog_profile' => $this->prestationUnit?->prestation?->relationLoaded('careCatalogProfile')
                        ? [
                            'category' => $this->prestationUnit->prestation->careCatalogProfile?->category,
                            'default_duration_days' => $this->prestationUnit->prestation->careCatalogProfile?->default_duration_days,
                            'default_frequency' => $this->prestationUnit->prestation->careCatalogProfile?->default_frequency,
                            'default_schedule_times' => $this->prestationUnit->prestation->careCatalogProfile?->default_schedule_times ?? [],
                            'default_instructions' => $this->prestationUnit->prestation->careCatalogProfile?->default_instructions,
                        ]
                        : null,
                ],
                'unit' => [
                    'id' => $this->prestationUnit?->unit?->id,
                    'name' => $this->prestationUnit?->unit?->name,
                ],
            ]),
            'prescription_item' => $this->whenLoaded('prescriptionItem', fn () => [
                'id' => $this->prescriptionItem?->id,
                'prescription_id' => $this->prescriptionItem?->prescription_id,
                'medication_id' => $this->prescriptionItem?->medication_id,
                'medication_name' => $this->prescriptionItem?->medication_name,
                'quantity' => $this->prescriptionItem?->quantity !== null ? (float) $this->prescriptionItem->quantity : null,
                'dosage' => $this->prescriptionItem?->dosage,
                'frequency' => $this->prescriptionItem?->frequency,
                'duration' => $this->prescriptionItem?->duration,
                'instructions' => $this->prescriptionItem?->instructions,
                'medication' => $this->prescriptionItem?->relationLoaded('medication') ? [
                    'id' => $this->prescriptionItem?->medication?->id,
                    'code' => $this->prescriptionItem?->medication?->code,
                    'brand' => ['name' => $this->prescriptionItem?->medication?->brand?->name],
                    'dci' => ['name' => $this->prescriptionItem?->medication?->dci?->name],
                ] : null,
            ]),
            'order' => $this->whenLoaded('order', fn () => [
                'id' => $this->order?->id,
                'reference' => $this->order?->reference,
                'priority' => $this->order?->priority?->value ?? $this->order?->priority,
                'created_at' => $this->order?->created_at,
                'updated_at' => $this->order?->updated_at,
                'unit' => $this->order?->relationLoaded('unit') ? [
                    'id' => $this->order->unit?->id,
                    'name' => $this->order->unit?->name,
                ] : null,
                'visit' => $this->order?->relationLoaded('visit') ? [
                    'id' => $this->order->visit?->id,
                    'arrival_at' => $this->order->visit?->arrival_at,
                    'patient' => $this->order->visit?->relationLoaded('patient') ? [
                        'id' => $this->order->visit->patient?->id,
                        'full_name' => $this->order->visit->patient?->full_name,
                    ] : null,
                ] : null,
            ]),
        ];
    }
}
