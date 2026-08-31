<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LaboratoryResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_item_id' => $this->order_item_id,
            'validated_by' => $this->validated_by,
            'validated_at' => $this->validated_at,
            'conclusion' => $this->conclusion,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'order_item' => new OrderItemResource($this->whenLoaded('orderItem')),
            'validator' => new UserResource($this->whenLoaded('validator')),
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'analyte_name' => $item->analyte_name,
                        'value' => $item->value,
                        'unit' => $item->unit,
                        'normal_range' => $item->normal_range,
                        'reference_min' => $item->reference_min !== null ? (float) $item->reference_min : null,
                        'reference_max' => $item->reference_max !== null ? (float) $item->reference_max : null,
                        'reference_text' => $item->reference_text,
                        'is_abnormal' => (bool) $item->is_abnormal,
                        'comment' => $item->comment,
                    ];
                });
            }),
        ];
    }
}
