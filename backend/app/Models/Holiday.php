<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = [
        'name',
        'date',
    ];

    public function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public static function isHoliday(\Carbon\Carbon $date): bool
    {
        return self::query()
            ->whereDate('date', $date->toDateString())
            ->exists();
    }
}

