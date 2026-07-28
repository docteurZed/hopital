<?php

namespace App\Services\File;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileService
{
    public function upload(
        UploadedFile $file,
        string $directory = 'uploads',
        string $disk = 'public'
    ): array {
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

        $path = $file->storeAs(
            $directory,
            $filename,
            $disk
        );

        return [
            'name' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'extension' => $file->getClientOriginalExtension(),
            'size' => $file->getSize(),
        ];
    }

    public function delete(
        ?string $filePath,
        string $disk = 'public'
    ): bool {
        if (
            $filePath &&
            Storage::disk($disk)->exists($filePath)
        ) {
            return Storage::disk($disk)->delete($filePath);
        }

        return false;
    }
}
