<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Services\Reporting\ReportingOverviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportingController extends Controller
{
    public function __construct(private readonly ReportingOverviewService $service) {}

    public function overview(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(PermissionEnum::VIEW_SETTINGS->value), 403);
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['today', 'yesterday', 'this_week', 'this_month', 'previous_month', 'this_year', 'custom'])],
            'date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ]);

        $user = $request->user();
        if (!$user->hasAnyRole(['super_administrateur', 'administrateur']) && !empty($filters['unit_id'])) {
            abort_unless($user->units()->whereKey((int) $filters['unit_id'])->exists(), 403);
        }

        return response()->json(['status' => true, 'data' => $this->service->overview($filters, $user)]);
    }
}
