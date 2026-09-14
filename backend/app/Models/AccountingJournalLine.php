<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AccountingJournalLine extends Model
{
    protected $fillable = ['accounting_journal_entry_id', 'accounting_account_id', 'label', 'debit', 'credit'];

    protected function casts(): array
    {
        return ['debit' => 'decimal:2', 'credit' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Les lignes comptables sont immuables.'));
        static::deleting(fn () => throw new LogicException('Les lignes comptables sont immuables.'));
    }

    public function entry() { return $this->belongsTo(AccountingJournalEntry::class, 'accounting_journal_entry_id'); }
    public function account() { return $this->belongsTo(AccountingAccount::class, 'accounting_account_id'); }
}