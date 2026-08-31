<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsumableIssuance extends Model
{
    protected $fillable = [
        'visit_id',
        'issued_by',
        'issued_at',
        'notes',
    ];

    public function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function items()
    {
        return $this->hasMany(ConsumableIssuanceItem::class);
    }
}
