<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AccountingJournalEntry extends Model
{
    protected $fillable = ['reference', 'journal', 'source_type', 'source_id', 'label', 'occurred_at', 'posted_by'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Les écritures comptables sont immuables.'));
        static::deleting(fn () => throw new LogicException('Les écritures comptables sont immuables.'));
    }

    public function lines() { return $this->hasMany(AccountingJournalLine::class); }
    public function poster() { return $this->belongsTo(User::class, 'posted_by'); }
}