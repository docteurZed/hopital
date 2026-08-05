<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LaboratorySpecimenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'visit_id' => $this->visit_id,
            'reference' => $this->reference,
            'type' => $this->type,
            'container' => $this->container,
            'collected_by' => $this->collected_by,
            'collected_at' => $this->collected_at,
            'received_at' => $this->received_at,
            'status' => $this->status?->value ?? $this->status,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'visit' => new VisitResourceV2($this->whenLoaded('visit')),
            'collector' => new UserResource($this->whenLoaded('collector')),
            'order_items' => OrderItemResource::collection($this->whenLoaded('orderItems')),
        ];
    }
}
