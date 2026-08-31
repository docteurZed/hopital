<?php

namespace App\Models;

use App\Enums\CashSessionStatusEnum;
use Illuminate\Database\Eloquent\Model;

class CashSession extends Model
{
    protected $fillable = [
        'user_id',
        'unit_id',
        'status',
        'opening_amount',
        'expected_amount',
        'declared_amount',
        'variance_amount',
        'opened_at',
        'closed_at',
        'remitted_at',
        'remitted_to',
        'notes',
        'closing_notes',
        'remittance_notes',
    ];

    public function casts(): array
    {
        return [
            'status' => CashSessionStatusEnum::class,
            'opening_amount' => 'decimal:2',
            'expected_amount' => 'decimal:2',
            'declared_amount' => 'decimal:2',
            'variance_amount' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'remitted_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function remittedToUser()
    {
        return $this->belongsTo(User::class, 'remitted_to');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
