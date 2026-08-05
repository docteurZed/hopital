<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matricule' => $this->matricule,
            'name' => $this->name,
            'code' => $this->code,
            'type' => $this->type?->value
                ?? $this->type,
            'description' => $this->description,
            'color' => $this->color,
            'icon' => $this->icon,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'responsibility' => $this->pivot?->responsibility?->value
                ?? $this->pivot?->responsibility,
            'is_primary' => $this->pivot?->is_primary ?? false,

            'users' => UserResource::collection(
                $this->whenLoaded('users')
            ),
            'prestations' => PrestationResource::collection(
                $this->whenLoaded('prestations')
            ),
            'prestation_ids' => $this->whenLoaded(
                'prestations',
                fn() => $this->prestations
                    ->pluck('id')
                    ->all()
            ),
        ];
    }
}
