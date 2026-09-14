<?php

namespace App\Models;

use App\Enums\BillingDocumentStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Billing extends Model
{
    protected $fillable = [
        'visit_id',
        'insurance_id',
        'insurance_authorization_id',
        'insurance_benefit_period_id',
        'reference',
        'status',
        'total_amount',
        'patient_amount',
        'insurance_amount',
        'paid_amount',
        'balance_due',
        'patient_balance_due',
        'insurance_balance_due',
        'created_by',
        'notes',
        'issued_at',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    public function casts(): array
    {
        return [
            'status' => BillingDocumentStatusEnum::class,
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'patient_amount' => 'decimal:2',
            'insurance_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'patient_balance_due' => 'decimal:2',
            'insurance_balance_due' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $billing): void {
            if (empty($billing->reference)) {
                $billing->reference = self::generateReference();
            }
        });
    }

    protected static function generateReference(): string
    {
        $year = now()->format('Y');
        $last = self::query()
            ->where('reference', 'like', "FACT-{$year}-%")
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

        return sprintf('FACT-%s-%05d', $year, $next);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items()
    {
        return $this->hasMany(BillingItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
