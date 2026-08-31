<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsumableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'category' => $this->category,
            'unit' => $this->unit,
            'is_active' => (bool) $this->is_active,
            'total_quantity_on_hand' => $this->total_quantity_on_hand !== null ? (float) $this->total_quantity_on_hand : 0.0,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
