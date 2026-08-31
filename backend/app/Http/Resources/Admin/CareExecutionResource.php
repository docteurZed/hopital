<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CareExecutionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_item_id' => $this->order_item_id,
            'provider_id' => $this->provider_id,
            'status' => $this->status?->value ?? $this->status,
            'planned_at' => $this->planned_at,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'details' => $this->details,
            'dose' => $this->dose,
            'has_incident' => (bool) $this->has_incident,
            'incident_notes' => $this->incident_notes,
            'cancelled_at' => $this->cancelled_at,
            'cancellation_reason' => $this->cancellation_reason,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'provider' => new UserResource($this->whenLoaded('provider')),
            'cancelled_by' => new UserResource($this->whenLoaded('cancelledBy')),
            'order_item' => new OrderItemResource($this->whenLoaded('orderItem')),
        ];
    }
}
