<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HospitalRoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'unit_id' => $this->unit_id,
            'code' => $this->code,
            'name' => $this->name,
            'room_type' => $this->room_type,
            'is_active' => $this->is_active,
            'beds' => HospitalBedResource::collection($this->whenLoaded('beds')),
        ];
    }
}
