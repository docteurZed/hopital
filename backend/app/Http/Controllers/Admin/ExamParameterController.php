<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModuleTypeEnum;
use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExamParameterRequest;
use App\Http\Resources\Admin\ExamParameterResource;
use App\Models\ExamParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamParameterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(PermissionEnum::VIEW_PRESTATIONS->value), 403);
        $filters = $request->validate(['prestation_id' => ['required', 'integer', 'exists:prestations,id']]);
        $items = ExamParameter::query()->where('prestation_id', $filters['prestation_id'])->with('ranges')->orderBy('sort_order')->get();
        return response()->json(['status' => true, 'data' => ExamParameterResource::collection($items)]);
    }

    public function store(ExamParameterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $ranges = $data['ranges'] ?? [];
        unset($data['ranges']);
        $parameter = ExamParameter::query()->create($data);
        $parameter->ranges()->createMany($ranges);
        return response()->json(['status' => true, 'data' => new ExamParameterResource($parameter)], 201);
    }

    public function update(ExamParameterRequest $request, ExamParameter $examParameter): JsonResponse
    {
        $data = $request->validated();
        $ranges = $data['ranges'] ?? [];
        unset($data['ranges']);
        $examParameter->update($data);
        $examParameter->ranges()->delete();
        $examParameter->ranges()->createMany($ranges);
        return response()->json(['status' => true, 'data' => new ExamParameterResource($examParameter)]);
    }

    public function destroy(Request $request, ExamParameter $examParameter): JsonResponse
    {
        abort_unless($request->user()?->can(PermissionEnum::UPDATE_PRESTATIONS->value), 403);
        $examParameter->delete();
        return response()->json(['status' => true]);
    }
}