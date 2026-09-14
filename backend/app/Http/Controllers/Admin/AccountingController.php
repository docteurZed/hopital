<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Services\Admin\AccountingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountingController extends Controller
{
    public function __construct(private readonly AccountingService $service) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(PermissionEnum::VIEW_ACCOUNTING->value), 403);
        $filters = $request->validate([
            'journal' => ['nullable', 'in:VENTES,ENCAISSEMENTS,ANNULATIONS'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);
        $entries = $this->service->entries($filters);

        return response()->json([
            'status' => true,
            'data' => collect($entries->items())->map(fn ($entry) => [
                'id' => $entry->id,
                'reference' => $entry->reference,
                'journal' => $entry->journal,
                'label' => $entry->label,
                'occurred_at' => $entry->occurred_at,
                'posted_by' => $entry->poster?->full_name,
                'lines' => $entry->lines->map(fn ($line) => [
                    'account_code' => $line->account?->code,
                    'account_name' => $line->account?->name,
                    'debit' => (float) $line->debit,
                    'credit' => (float) $line->credit,
                ]),
            ]),
            'meta' => ['current_page' => $entries->currentPage(), 'last_page' => $entries->lastPage(), 'per_page' => $entries->perPage(), 'total' => $entries->total()],
        ]);
    }

    public function balances(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(PermissionEnum::VIEW_ACCOUNTING->value), 403);

        return response()->json(['status' => true, 'data' => $this->service->balances()]);
    }
}