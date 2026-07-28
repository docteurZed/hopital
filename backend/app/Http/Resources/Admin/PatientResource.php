<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'gender' => $this->gender,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'initials' => $this->initials,
            'full_name' => $this->full_name,
            'birth_date' => $this->birth_date,
            'estimated_age' => $this->estimated_age,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'profession' => $this->profession,
            'marital_status' => $this->marital_status,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact_phone' => $this->emergency_contact_phone,
            'emergency_contact_relationship' => $this->emergency_contact_relationship,
            'insurance_id' => $this->insurance_id,
            'insurance_number' => $this->insurance_number,
            'blood_group' => $this->blood_group,
            'rhesus' => $this->rhesus,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'insurance' => new InsuranceResource($this->whenLoaded('insurance')),
        ];
    }
}
