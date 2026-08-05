<?php

namespace App\Models;

use App\Enums\CareExecutionStatusEnum;
use Illuminate\Database\Eloquent\Model;

class CareExecution extends Model
{
    protected $fillable = [
        'order_item_id',
        'provider_id',
        'status',
        'planned_at',
        'started_at',
        'completed_at',
        'details',
    ];

    public function casts(): array
    {
        return [
            'status' => CareExecutionStatusEnum::class,
            'planned_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }
}
