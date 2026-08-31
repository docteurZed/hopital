<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consumable extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'unit',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $consumable): void {
            if (empty($consumable->code)) {
                $consumable->code = self::generateCode();
            }
        });
    }

    private static function generateCode(): string
    {
        $last = self::query()->where('code', 'like', 'CONSO-%')->orderByDesc('id')->value('code');
        $next = 1;
        if ($last && preg_match('/CONSO-(\d+)/', $last, $matches)) {
            $next = (int) $matches[1] + 1;
        }

        return sprintf('CONSO-%05d', $next);
    }

    public function stocks()
    {
        return $this->hasMany(ConsumableStock::class);
    }
}
