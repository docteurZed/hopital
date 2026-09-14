<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillingDocumentStatusEnum;
use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BillingGenerateRequest;
use App\Http\Requests\Admin\PaymentStoreRequest;
use App\Http\Resources\Admin\BillingResource;
use App\Http\Resources\Admin\PaymentResource;
use App\Models\Billing;
use App\Models\Visit;
use App\Services\Admin\BillingService;
use App\Services\Admin\UnitAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
        private readonly UnitAccessService $unitAccess,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_BILLINGS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'status' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $paginator = $this->billingService->paginate($filters, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Factures recuperees avec succes',
            'data' => BillingResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_BILLINGS->value);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json([
            'status' => true,
            'data' => $this->billingService->stats($filters, $request->user()),
        ]);
    }

    public function show(Request $request, Billing $billing): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_BILLINGS->value);
        $this->ensureBillingAccess($request, $billing);
        $this->ensureVisitAccess($request, $billing->visit);

        $data = $this->billingService->find($billing->id);

        return response()->json([
            'status' => true,
            'message' => 'Facture recuperee avec succes',
            'data' => new BillingResource($data),
        ]);
    }

    public function store(BillingGenerateRequest $request): JsonResponse
    {
        $visit = Visit::query()->findOrFail((int) $request->validated('visit_id'));
        $this->ensureVisitAccess($request, $visit);

        $billing = $this->billingService->generateFromVisit($visit, $request->user(), $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Facture generee avec succes',
            'data' => new BillingResource($billing),
        ], 201);
    }

    public function issue(Request $request, Billing $billing): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::CREATE_BILLINGS->value);
        $this->ensureBillingAccess($request, $billing);
        $this->ensureVisitAccess($request, $billing->visit);

        if (($billing->status?->value ?? $billing->status) === BillingDocumentStatusEnum::CANCELLED->value) {
            abort(422, 'Impossible d emettre une facture annulee.');
        }

        $issued = $this->billingService->issue($billing, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Facture emise avec succes',
            'data' => new BillingResource($issued),
        ]);
    }

    public function cancel(Request $request, Billing $billing): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::CANCEL_BILLINGS->value);
        $this->ensureBillingAccess($request, $billing);
        $this->ensureVisitAccess($request, $billing->visit);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $cancelled = $this->billingService->cancel($billing, $request->user(), $data['reason']);

        return response()->json([
            'status' => true,
            'message' => 'Facture annulee avec succes',
            'data' => new BillingResource($cancelled),
        ]);
    }

    public function recordPayment(PaymentStoreRequest $request, Billing $billing): JsonResponse
    {
        $this->ensureBillingAccess($request, $billing);
        $this->ensureVisitAccess($request, $billing->visit);
        $result = $this->billingService->recordPayment($billing, $request->user(), $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Paiement enregistre avec succes',
            'data' => [
                'payment' => new PaymentResource($result['payment']),
                'billing' => new BillingResource($result['billing']),
                'allocated_amount' => $result['allocated_amount'],
                'advance_amount' => $result['advance_amount'],
            ],
        ], 201);
    }

    public function payments(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_BILLINGS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'billing_id' => ['nullable', 'integer', 'exists:billings,id'],
            'payer_type' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $paginator = $this->billingService->paymentHistory($filters, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Paiements recuperes avec succes',
            'data' => PaymentResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }

    private function ensureVisitAccess(Request $request, Visit $visit): void
    {
        abort_unless($request->user() && $this->unitAccess->canAccessVisit($request->user(), $visit), 403);
    }

    private function ensureBillingAccess(Request $request, Billing $billing): void
    {
        $user = $request->user();
        if (!$user || !$this->billingService->canAccess($billing, $user)) {
            abort(403, 'Vous n\'êtes pas autorisé à accéder à cette facture.');
        }
    }
}
