<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicalDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'patient_id' => $this->patient_id, 'encounter_id' => $this->encounter_id, 'document_type' => $this->document_type, 'title' => $this->title, 'original_name' => $this->original_name, 'mime_type' => $this->mime_type, 'size' => $this->size, 'created_at' => $this->created_at, 'uploader' => new UserResource($this->whenLoaded('uploader'))];
    }
}
