<?php

namespace App\Enums;

enum ModuleTypeEnum: string
{
    case CONSULTATION = 'consultation';
    case LABORATORY = 'laboratory';
    case IMAGING = 'imaging';
    case CARE = 'care';
    case HOSPITALIZATION = 'hospitalization';
    case NONE = 'none';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
