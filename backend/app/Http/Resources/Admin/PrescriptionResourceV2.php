<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrescriptionResourceV2 extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'visit_id' => $this->visit_id,
            'order_id' => $this->order_id,
            'prescribed_by' => $this->prescribed_by,
            'prescribed_at' => $this->prescribed_at,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'visit' => new VisitResource($this->whenLoaded('visit')),
            'order' => new OrderResource($this->whenLoaded('order')),
            'prescriber' => new UserResource($this->whenLoaded('prescriber')),
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'prescription_id' => $item->prescription_id,
                        'medication_id' => $item->medication_id,
                        'medication_name' => $item->medication_name,
                        'quantity' => (float) $item->quantity,
                        'dosage' => $item->dosage,
                        'frequency' => $item->frequency,
                        'duration' => $item->duration,
                        'instructions' => $item->instructions,
                        'medication' => $item->relationLoaded('medication') ? [
                            'id' => $item->medication?->id,
                            'brand' => $item->medication?->brand?->name,
                            'dci' => $item->medication?->dci?->name,
                            'form' => $item->medication?->form?->name,
                            'route' => $item->medication?->route?->name,
                            'code' => $item->medication?->code,
                        ] : null,
                    ];
                });
            }),
            'dispensations_count' => $this->whenCounted('dispensations'),
        ];
    }
}
