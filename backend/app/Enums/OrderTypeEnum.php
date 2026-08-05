<?php

namespace App\Enums;

enum OrderTypeEnum: string
{
    case CONSULTATION = 'CONSULTATION';
    case LAB = 'LAB';
    case IMAGING = 'IMAGING';
    case CARE = 'CARE';
    case PHARMACY = 'PHARMACY';
    case SURGERY = 'SURGERY';
    case HOSPITALIZATION = 'HOSPITALIZATION';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
