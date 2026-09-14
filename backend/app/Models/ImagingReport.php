<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImagingReport extends Model
{
    protected $fillable = [
        'order_item_id',
        'validated_by',
        'validated_at',
        'report',
        'conclusion',
        'attachments',
    ];

    public function casts(): array
    {
        return [
            'validated_at' => 'datetime',
            'attachments' => 'array',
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

    public function revisions()
    {
        return $this->hasMany(ImagingReportRevision::class)->orderBy('recorded_at');
    }

    public function items()
    {
        return $this->hasMany(ImagingReportItem::class)->orderBy('id');
    }
}
