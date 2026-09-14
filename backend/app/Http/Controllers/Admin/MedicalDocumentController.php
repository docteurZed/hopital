<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MedicalDocumentResource;
use App\Models\MedicalDocument;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MedicalDocumentController extends Controller
{
    public function index(Request $request, Patient $patient): JsonResponse
    {
        $this->authorize($request, PermissionEnum::VIEW_PATIENTS->value);
        $documents = $patient->medicalDocuments()->with('uploader')->latest()->get();

        return response()->json(['status' => true, 'data' => MedicalDocumentResource::collection($documents)]);
    }

    public function store(Request $request, Patient $patient): JsonResponse
    {
        $this->authorize($request, PermissionEnum::UPDATE_PATIENTS->value);
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'title' => ['nullable', 'string', 'max:255'],
            'document_type' => ['required', Rule::in(['clinical_note', 'prescription', 'consent', 'external_result', 'discharge_summary', 'other'])],
            'encounter_id' => ['nullable', 'integer', 'exists:encounters,id'],
        ]);
        if (!empty($data['encounter_id']) && !$patient->encounters()->whereKey($data['encounter_id'])->exists()) {
            abort(422, 'L’encounter sélectionné ne correspond pas à ce patient.');
        }

        $file = $data['file'];
        $path = $file->storeAs('medical-documents/' . $patient->id, Str::uuid() . '.' . $file->getClientOriginalExtension(), 'local');
        $document = $patient->medicalDocuments()->create([
            'encounter_id' => $data['encounter_id'] ?? null,
            'document_type' => $data['document_type'],
            'title' => $data['title'] ?: $file->getClientOriginalName(),
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json(['status' => true, 'data' => new MedicalDocumentResource($document->load('uploader'))], 201);
    }

    public function download(Request $request, MedicalDocument $medicalDocument)
    {
        $this->authorize($request, PermissionEnum::VIEW_PATIENTS->value);
        abort_unless(Storage::disk('local')->exists($medicalDocument->path), 404);

        return response()->download(
            Storage::disk('local')->path($medicalDocument->path),
            $medicalDocument->original_name,
        );
    }

    private function authorize(Request $request, string $permission): void { abort_unless($request->user()?->can($permission), 403); }
}
