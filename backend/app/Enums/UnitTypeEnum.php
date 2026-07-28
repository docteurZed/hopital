<?php

namespace App\Enums;

enum UnitTypeEnum: string
{
    case CLINIC = 'clinic';
    case MEDICO_TECHNIQUE = 'medico_technique';
    case ADMIN = 'admin';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
