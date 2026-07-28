<?php

namespace App\Http\Controllers\File;

use App\Http\Controllers\Controller;
use App\Http\Requests\File\FileRequest;
use App\Services\File\FileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FileController extends Controller
{
    protected FileService $fileService;

    public function __construct(FileService $fileService)
    {
        $this->fileService = $fileService;
    }

    public function store(FileRequest $request): JsonResponse
    {
        $file = $this->fileService->upload(
            $request->file('file')
        );

        return response()->json([
            'status' => true,
            'message' => 'Fichier uploadé avec succès',
            'data' => $file,
        ], 201);
    }
}
