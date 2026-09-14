<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'patient_id' => $this->patient_id, 'unit_id' => $this->unit_id, 'professional_id' => $this->professional_id, 'appointment_resource_id' => $this->appointment_resource_id, 'type' => $this->type, 'status' => $this->status, 'start_at' => $this->start_at, 'end_at' => $this->end_at, 'reason' => $this->reason, 'notes' => $this->notes, 'checked_in_at' => $this->checked_in_at, 'cancellation_reason' => $this->cancellation_reason, 'patient' => new PatientResource($this->whenLoaded('patient')), 'unit' => new UnitResource($this->whenLoaded('unit')), 'professional' => new UserResource($this->whenLoaded('professional')), 'resource' => $this->whenLoaded('resource', fn () => ['id' => $this->resource?->id, 'name' => $this->resource?->name])];
    }
}
