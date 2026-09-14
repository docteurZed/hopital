<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'encounter_id' => $this->encounter_id,
            'reference' => $this->reference,
            'status' => $this->status?->value ?? $this->status,
            'arrival_at' => $this->arrival_at,
            'closed_at' => $this->closed_at,
            'created_by' => $this->created_by,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'patient' => $this->whenLoaded('patient', function () {
                return [
                    'id' => $this->patient?->id,
                    'reference' => $this->patient?->reference,
                    'initials' => $this->patient?->initials,
                    'full_name' => $this->patient?->full_name,
                    'gender' => $this->patient?->gender,
                    'birth_date' => $this->patient?->birth_date,
                    'phone' => $this->patient?->phone,
                    'insurances' => $this->patient?->relationLoaded('insurances')
                        ? PatientInsuranceResource::collection($this->patient->insurances)
                        : [],
                ];
            }),
            'creator' => new UserResource($this->whenLoaded('creator')),
            'encounter' => $this->whenLoaded('encounter', function () {
                return [
                    'id' => $this->encounter?->id,
                    'episode_of_care_id' => $this->encounter?->episode_of_care_id,
                    'type' => $this->encounter?->type,
                    'status' => $this->encounter?->status,
                ];
            }),
            'orders' => OrderResource::collection($this->whenLoaded('orders')),
        ];
    }
}
