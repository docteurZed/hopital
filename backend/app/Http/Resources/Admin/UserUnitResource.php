<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserUnitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'unit_id' => $this->unit_id,
            'responsibility' => $this->responsibility?->value
                ?? $this->responsibility,
            'is_primary' => $this->is_primary,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'user' => new UserResource(
                $this->whenLoaded('user')
            ),
            'unit' => new UnitResource(
                $this->whenLoaded('unit')
            ),
        ];
    }
}
