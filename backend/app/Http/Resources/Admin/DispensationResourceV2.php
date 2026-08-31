<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DispensationResourceV2 extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'prescription_id' => $this->prescription_id,
            'dispensed_by' => $this->dispensed_by,
            'dispensed_at' => $this->dispensed_at,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'prescription' => new PrescriptionResource($this->whenLoaded('prescription')),
            'dispenser' => new UserResource($this->whenLoaded('dispenser')),
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'prescription_item_id' => $item->prescription_item_id,
                        'pharmacy_stock_id' => $item->pharmacy_stock_id,
                        'quantity_dispensed' => (float) $item->quantity_dispensed,
                        'prescription_item' => $item->relationLoaded('prescriptionItem') ? [
                            'id' => $item->prescriptionItem?->id,
                            'medication_id' => $item->prescriptionItem?->medication_id,
                            'medication_name' => $item->prescriptionItem?->medication_name,
                            'dosage' => $item->prescriptionItem?->dosage,
                            'frequency' => $item->prescriptionItem?->frequency,
                            'duration' => $item->prescriptionItem?->duration,
                        ] : null,
                        'pharmacy_stock' => $item->relationLoaded('pharmacyStock') ? [
                            'id' => $item->pharmacyStock?->id,
                            'quantity_on_hand' => (float) ($item->pharmacyStock?->quantity_on_hand ?? 0),
                            'medication' => [
                                'id' => $item->pharmacyStock?->medication?->id,
                                'name' => $item->pharmacyStock?->medication?->name,
                            ],
                        ] : null,
                    ];
                });
            }),
        ];
    }
}
