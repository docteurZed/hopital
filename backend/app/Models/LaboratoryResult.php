<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaboratoryResult extends Model
{
    protected $fillable = [
        'order_item_id',
        'validated_by',
        'validated_at',
        'conclusion',
    ];

    public function casts(): array
    {
        return [
            'validated_at' => 'datetime',
        ];
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function items()
    {
        return $this->hasMany(LaboratoryResultItem::class);
    }

    public function revisions()
    {
        return $this->hasMany(LaboratoryResultRevision::class)->orderBy('recorded_at');
    }
}
