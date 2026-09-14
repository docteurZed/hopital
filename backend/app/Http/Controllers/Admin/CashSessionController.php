<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CashSessionCloseRequest;
use App\Http\Requests\Admin\CashSessionOpenRequest;
use App\Http\Requests\Admin\CashSessionRemitRequest;
use App\Http\Resources\Admin\CashSessionResource;
use App\Models\CashSession;
use App\Services\Admin\CashSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashSessionController extends Controller
{
    public function __construct(private readonly CashSessionService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::MANAGE_CASH_SESSIONS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'status' => ['nullable', 'string'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $paginator = $this->service->paginate($filters, $request->user());

        return response()->json([
            'status' => true,
            'data' => CashSessionResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $this->ensureAnyPermission($request, [PermissionEnum::MANAGE_CASH_SESSIONS->value, PermissionEnum::RECORD_PAYMENTS->value]);

        $session = $this->service->current($request->user());

        return response()->json([
            'status' => true,
            'data' => $session ? new CashSessionResource($session) : null,
        ]);
    }

    public function show(Request $request, CashSession $cashSession): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::MANAGE_CASH_SESSIONS->value);
        $this->ensureSessionAccess($request, $cashSession);

        return response()->json([
            'status' => true,
            'data' => new CashSessionResource($this->service->find($cashSession->id)),
        ]);
    }

    public function open(CashSessionOpenRequest $request): JsonResponse
    {
        $session = $this->service->open($request->user(), $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Caisse ouverte avec succès',
            'data' => new CashSessionResource($session),
        ], 201);
    }

    public function close(CashSessionCloseRequest $request, CashSession $cashSession): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::MANAGE_CASH_SESSIONS->value);
        $this->ensureSessionAccess($request, $cashSession);
        $session = $this->service->close($cashSession, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Caisse clôturée avec succès',
            'data' => new CashSessionResource($session),
        ]);
    }

    public function remit(CashSessionRemitRequest $request, CashSession $cashSession): JsonResponse
    {
        $session = $this->service->remit($cashSession, $request->user(), $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Versement enregistré avec succès',
            'data' => new CashSessionResource($session),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }

    private function ensureAnyPermission(Request $request, array $permissions): void
    {
        $user = $request->user();
        if (!$user || !collect($permissions)->contains(fn (string $permission) => $user->can($permission))) {
            abort(403, 'Vous n\'etes pas autorise a effectuer cette action.');
        }
    }

    private function ensureSessionAccess(Request $request, CashSession $cashSession): void
    {
        $user = $request->user();
        if (!$user || !$this->service->canAccess($cashSession, $user)) {
            abort(403, 'Vous n\'êtes pas autorisé à accéder à cette caisse.');
        }
    }
}
