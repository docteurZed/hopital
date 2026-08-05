<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationRoute extends Model
{
    protected $fillable = [
        'name',
        'code',
    ];
}
