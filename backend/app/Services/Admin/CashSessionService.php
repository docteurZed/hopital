<?php

namespace App\Services\Admin;

use App\Enums\CashSessionStatusEnum;
use App\Models\CashSession;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashSessionService
{
    public function paginate(array $filters = [], ?User $user = null): LengthAwarePaginator
    {
        $query = CashSession::query()
            ->with(['user', 'unit', 'remittedToUser'])
            ->latest('opened_at');

        if ($user && !$this->isAdministrator($user)) {
            $query->where('user_id', $user->id);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['user_id']) && (!$user || $this->isAdministrator($user))) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function current(User $user): ?CashSession
    {
        return CashSession::query()
            ->where('user_id', $user->id)
            ->where('status', CashSessionStatusEnum::OPEN->value)
            ->with(['user', 'unit'])
            ->first();
    }

    public function find(int $id): CashSession
    {
        return CashSession::query()
            ->with([
                'user', 'unit', 'remittedToUser',
                'payments' => fn ($query) => $query->latest('paid_at'),
                'payments.visit.patient',
                'payments.billing',
                'payments.recorder',
            ])
            ->findOrFail($id);
    }

    /**
     * Montant theorique actuellement attendu dans le tiroir-caisse (fond de depart + especes
     * encaissees depuis l'ouverture) — affiche au caissier avant qu'il ne compte et declare.
     */
    public function expectedAmount(CashSession $session): float
    {
        $cashCollected = (float) $session->payments()->where('payment_method', 'cash')->sum('amount');

        return round((float) $session->opening_amount + $cashCollected, 2);
    }

    public function open(User $user, array $data): CashSession
    {
        if ($this->current($user)) {
            throw ValidationException::withMessages([
                'user_id' => ['Vous avez déjà une caisse ouverte. Clôturez-la avant d\'en ouvrir une nouvelle.'],
            ]);
        }

        return CashSession::query()->create([
            'user_id' => $user->id,
            'unit_id' => $data['unit_id'] ?? null,
            'status' => CashSessionStatusEnum::OPEN->value,
            'opening_amount' => round((float) ($data['opening_amount'] ?? 0), 2),
            'opened_at' => now(),
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function close(CashSession $session, array $data): CashSession
    {
        if ($session->status !== CashSessionStatusEnum::OPEN) {
            throw ValidationException::withMessages([
                'session' => ['Cette caisse n\'est plus ouverte.'],
            ]);
        }

        return DB::transaction(function () use ($session, $data) {
            $expected = $this->expectedAmount($session);
            $declared = round((float) $data['declared_amount'], 2);
            $variance = round($declared - $expected, 2);

            if ($variance !== 0.0 && empty(trim((string) ($data['closing_notes'] ?? '')))) {
                throw ValidationException::withMessages([
                    'closing_notes' => ['Le montant compté ne correspond pas au montant théorique (écart de ' . $variance . '). Vous devez justifier cet écart.'],
                ]);
            }

            $session->update([
                'status' => CashSessionStatusEnum::CLOSED->value,
                'expected_amount' => $expected,
                'declared_amount' => $declared,
                'variance_amount' => $variance,
                'closed_at' => now(),
                'closing_notes' => $data['closing_notes'] ?? null,
            ]);

            return $session->fresh(['user', 'unit']);
        });
    }

    public function canAccess(CashSession $session, User $user): bool
    {
        return $this->isAdministrator($user) || (int) $session->user_id === (int) $user->id;
    }

    private function isAdministrator(User $user): bool
    {
        return $user->hasAnyRole(['super_administrateur', 'administrateur']);
    }

    public function remit(CashSession $session, User $accountant, array $data): CashSession
    {
        if ($session->status !== CashSessionStatusEnum::CLOSED) {
            throw ValidationException::withMessages([
                'session' => ['Seule une caisse clôturée peut être versée à la comptabilité.'],
            ]);
        }

        $session->update([
            'status' => CashSessionStatusEnum::REMITTED->value,
            'remitted_at' => now(),
            'remitted_to' => $accountant->id,
            'remittance_notes' => $data['remittance_notes'] ?? null,
        ]);

        return $session->fresh(['user', 'unit', 'remittedToUser']);
    }
}
