<?php

namespace App\Models;

use App\Enums\UserGenderEnum;
use Illuminate\Database\Eloquent\Model;

class VitalSignReferenceRange extends Model
{
    protected $fillable = [
        'vital_sign_definition_id',
        'gender',
        'age_min_months',
        'age_max_months',
        'normal_min',
        'normal_max',
        'normal_text',
    ];

    public function casts(): array
    {
        return [
            'gender' => UserGenderEnum::class,
        ];
    }

    public function definition()
    {
        return $this->belongsTo(VitalSignDefinition::class, 'vital_sign_definition_id');
    }
}
