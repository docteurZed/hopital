<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HospitalBedResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => $this->status,
            'room' => $this->whenLoaded('room', fn () => [
                'id' => $this->room?->id,
                'code' => $this->room?->code,
                'name' => $this->room?->name,
                'room_type' => $this->room?->room_type,
            ]),
        ];
    }
}
