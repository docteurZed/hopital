<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EncounterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'episode_of_care_id' => $this->episode_of_care_id,
            'visit_id' => $this->visit_id,
            'type' => $this->type,
            'status' => $this->status,
            'started_at' => $this->started_at,
            'ended_at' => $this->ended_at,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'consultation' => new ConsultationResourceV2($this->whenLoaded('consultation')),
            'visit' => new VisitResource($this->whenLoaded('visit')),
            'orders' => OrderResource::collection($this->whenLoaded('orders')),
        ];
    }
}