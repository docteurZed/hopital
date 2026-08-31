<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientMedicalInfoValueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'medical_info_id' => $this->medical_information_definition_id,
            'value' => $this->value,
            'comment' => $this->comment,
            'recorded_at' => $this->recorded_at,
            'medical_info' => $this->whenLoaded('definition', fn () => [
                'id' => $this->definition?->id,
                'code' => $this->definition?->code,
                'label' => $this->definition?->label,
                'type' => $this->definition?->type,
                'options' => $this->definition?->options,
                'group' => $this->definition?->group,
            ]),
            'recorded_by' => new UserResource($this->whenLoaded('recorder')),
        ];
    }
}
