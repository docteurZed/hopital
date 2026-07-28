<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matricule' => $this->matricule,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'full_name' => $this->full_name,
            'initials' => $this->initials,
            'gender' => $this->gender?->value
                ?? $this->gender,
            'title' => $this->title?->value
                ?? $this->title,
            'birth_date' => $this->birth_date,
            'phone' => $this->phone,
            'address' => $this->address,
            'profile_photo' => $this->profile_photo,
            'specialty' => $this->specialty,
            'is_active' => $this->is_active,
            'role' => $this->role?->name,
            'permissions' => $this->all_permissions
                ->pluck('name')
                ->values(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'units' => UnitResource::collection(
                $this->whenLoaded('units')
            ),
        ];
    }
}
