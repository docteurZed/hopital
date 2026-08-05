<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Constante extends Model
{
    protected $fillable = [
        'code',
        'name',
        'unit',
        'description',
        'is_active',
    ];

    public function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function ranges()
    {
        return $this->hasMany(ConstanteRange::class);
    }
}
