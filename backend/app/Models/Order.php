<?php

namespace App\Models;

use App\Enums\OrderPriorityEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\OrderTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'visit_id',
        'parent_order_id',
        'unit_id',
        'requested_by',
        'reference',
        'priority',
        'status',
        'notes',
    ];

    public function casts(): array
    {
        return [
            'type' => OrderTypeEnum::class,
            'priority' => OrderPriorityEnum::class,
            'status' => OrderStatusEnum::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            if (empty($order->reference)) {
                $order->reference = self::generateReference();
            }
        });
    }

    protected static function generateReference(): string
    {
        $year = now()->format('Y');
        $last = self::query()
            ->where('reference', 'like', "ORD-{$year}-%")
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

        return sprintf('ORD-%s-%05d', $year, $next);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function parentOrder()
    {
        return $this->belongsTo(self::class, 'parent_order_id');
    }

    public function childOrders()
    {
        return $this->hasMany(self::class, 'parent_order_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }
}
