<?php

namespace App\Models;

use App\Enums\PaymentPayerTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Payment extends Model
{
    protected $fillable = [
        'visit_id',
        'billing_id',
        'cash_session_id',
        'reference',
        'amount',
        'payer_type',
        'insurance_id',
        'payment_method',
        'paid_at',
        'recorded_by',
        'notes',
    ];

    public function casts(): array
    {
        return [
            'payer_type' => PaymentPayerTypeEnum::class,
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            if (empty($payment->reference)) {
                $payment->reference = self::generateReference();
            }
        });
    }

    protected static function generateReference(): string
    {
        $year = now()->format('Y');
        $last = self::query()
            ->where('reference', 'like', "PAY-{$year}-%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('reference');

        $next = 1;
        if ($last) {
            $suffix = Str::afterLast($last, '-');
            if (ctype_digit($suffix)) {
                $next = (int) $suffix + 1;
            }
        }

        return sprintf('PAY-%s-%05d', $year, $next);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function billing()
    {
        return $this->belongsTo(Billing::class);
    }

    public function cashSession()
    {
        return $this->belongsTo(CashSession::class);
    }

    public function insurance()
    {
        return $this->belongsTo(Insurance::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
