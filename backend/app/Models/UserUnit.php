<?php

namespace App\Models;

use App\Enums\UserResponsibilityEnum;
use Illuminate\Database\Eloquent\Model;

class UserUnit extends Model
{
    protected $fillable = [
        'user_id',
        'unit_id',
        'responsibility',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'responsibility' => UserResponsibilityEnum::class,
            'is_primary' => 'boolean',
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
}
