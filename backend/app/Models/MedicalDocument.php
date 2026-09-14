<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalDocument extends Model
{
    protected $fillable = ['patient_id', 'encounter_id', 'document_type', 'title', 'original_name', 'path', 'mime_type', 'size', 'uploaded_by'];

    public function patient() { return $this->belongsTo(Patient::class); }
    public function encounter() { return $this->belongsTo(Encounter::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
}
