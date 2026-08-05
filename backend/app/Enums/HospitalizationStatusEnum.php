<?php

namespace App\Enums;

enum HospitalizationStatusEnum: string
{
    case ADMITTED = 'admitted';
    case DISCHARGED = 'discharged';
    case CANCELLED = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
