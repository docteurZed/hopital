<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImagingReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_item_id' => $this->order_item_id,
            'validated_by' => $this->validated_by,
            'validated_at' => $this->validated_at,
            'report' => $this->report,
            'conclusion' => $this->conclusion,
            'attachments' => $this->attachments,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'parameter_id' => $item->parameter_id,
                'parameter_key' => $item->parameter_key,
                'parameter_label' => $item->parameter_label,
                'value' => $item->value,
                'unit' => $item->unit,
            ])),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'order_item' => new OrderItemResource($this->whenLoaded('orderItem')),
            'validator' => new UserResource($this->whenLoaded('validator')),
        ];
    }
}
