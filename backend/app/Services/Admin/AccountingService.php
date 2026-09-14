<?php

namespace App\Services\Admin;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    public function postBilling(Billing $billing, User $user): AccountingJournalEntry
    {
        return $this->post($billing, $user, 'VENTES', "Facture {$billing->reference}", now(), [
            ['411', $billing->total_amount, 0],
            ['706', 0, $billing->total_amount],
        ]);
    }

    public function postPayment(Payment $payment, User $user): AccountingJournalEntry
    {
        $accountCode = match ($payment->payment_method) {
            'cash' => '512',
            'mobile_money' => '514',
            default => '521',
        };

        return $this->post($payment, $user, 'ENCAISSEMENTS', "Règlement {$payment->reference}", $payment->paid_at ?? now(), [
            [$accountCode, $payment->amount, 0],
            ['411', 0, $payment->amount],
        ]);
    }

    public function reverseBilling(Billing $billing, User $user): AccountingJournalEntry
    {
        return $this->post($billing, $user, 'ANNULATIONS', "Annulation facture {$billing->reference}", now(), [
            ['706', $billing->total_amount, 0],
            ['411', 0, $billing->total_amount],
        ], 'billing_cancellation');
    }

    public function entries(array $filters = []): LengthAwarePaginator
    {
        return AccountingJournalEntry::query()
            ->with('lines.account', 'poster')
            ->when($filters['journal'] ?? null, fn ($query, $journal) => $query->where('journal', $journal))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('occurred_at', '<=', $date))
            ->latest('occurred_at')
            ->paginate((int) ($filters['per_page'] ?? 25));
    }

    public function balances(): array
    {
        return AccountingAccount::query()->withSum('lines as debit_total', 'debit')->withSum('lines as credit_total', 'credit')->orderBy('code')->get()
            ->map(fn (AccountingAccount $account) => [
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'debit' => (float) ($account->debit_total ?? 0),
                'credit' => (float) ($account->credit_total ?? 0),
                'balance' => round((float) ($account->debit_total ?? 0) - (float) ($account->credit_total ?? 0), 2),
            ])->all();
    }

    private function post(object $source, User $user, string $journal, string $label, mixed $occurredAt, array $lines, ?string $sourceType = null): AccountingJournalEntry
    {
        return DB::transaction(function () use ($source, $user, $journal, $label, $occurredAt, $lines, $sourceType) {
            $sourceType ??= $source::class;
            $existing = AccountingJournalEntry::query()->where('source_type', $sourceType)->where('source_id', $source->id)->first();
            if ($existing) return $existing->load('lines.account', 'poster');

            $debit = array_sum(array_column($lines, 1));
            $credit = array_sum(array_column($lines, 2));
            if (round($debit, 2) !== round($credit, 2) || $debit <= 0) {
                throw ValidationException::withMessages(['accounting' => ['Une écriture comptable doit être équilibrée et non nulle.']]);
            }

            $entry = AccountingJournalEntry::query()->create([
                'reference' => 'ECR-' . now()->format('Y') . '-' . str_pad((string) (AccountingJournalEntry::query()->count() + 1), 6, '0', STR_PAD_LEFT),
                'journal' => $journal,
                'source_type' => $sourceType,
                'source_id' => $source->id,
                'label' => $label,
                'occurred_at' => $occurredAt,
                'posted_by' => $user->id,
            ]);
            foreach ($lines as [$code, $lineDebit, $lineCredit]) {
                $account = AccountingAccount::query()->where('code', $code)->firstOrFail();
                $entry->lines()->create(['accounting_account_id' => $account->id, 'label' => $label, 'debit' => $lineDebit, 'credit' => $lineCredit]);
            }
            return $entry->load('lines.account', 'poster');
        });
    }
}