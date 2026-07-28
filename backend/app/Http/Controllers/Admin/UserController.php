<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Http\Resources\Admin\UserResource;
use App\Models\User;
use App\Services\Admin\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::VIEW_USERS->value);

        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
            'role_group' => ['nullable', Rule::in(['clinical', 'admin', 'tech'])],
        ]);

        $result = $this->userService->paginate($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => true,
            'message' => 'Utilisateurs récupérés avec succès',
            'data' => UserResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $result['stats'],
            'role_counts' => $result['role_counts'],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        $this->ensurePermission(request(), PermissionEnum::VIEW_USERS->value);

        return response()->json([
            'status' => true,
            'message' => 'Utilisateur récupéré avec succès',
            'data' => new UserResource($this->userService->find($user->id)),
        ]);
    }

    public function store(UserRequest $request): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::CREATE_USERS->value);

        $user = $this->userService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Utilisateur créé avec succès',
            'data' => new UserResource($user),
        ], 201);
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_USERS->value);

        $updatedUser = $this->userService->update($request->validated(), $user);

        return response()->json([
            'status' => true,
            'message' => 'Utilisateur mis à jour avec succès',
            'data' => new UserResource($updatedUser),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        $request = request();
        $this->ensurePermission($request, PermissionEnum::DELETE_USERS->value);

        if ((int) $request->user()->id === (int) $user->id) {
            throw ValidationException::withMessages([
                'user' => ['Vous ne pouvez pas supprimer votre propre compte.'],
            ]);
        }

        $this->userService->delete($user);

        return response()->json([
            'status' => true,
            'message' => 'Utilisateur supprimé avec succès',
        ]);
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        $this->ensurePermission($request, PermissionEnum::UPDATE_USERS->value);

        if ((int) $request->user()->id === (int) $user->id) {
            throw ValidationException::withMessages([
                'user' => ['Vous ne pouvez pas modifier votre propre statut actif.'],
            ]);
        }

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updatedUser = $this->userService->toggleStatus($user, $validated['is_active']);

        return response()->json([
            'status' => true,
            'message' => 'Statut utilisateur mis à jour avec succès',
            'data' => new UserResource($updatedUser),
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        if (!$request->user() || !$request->user()->can($permission)) {
            abort(403, 'Vous n\'êtes pas autorisé à effectuer cette action.');
        }
    }
}
