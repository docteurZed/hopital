<?php

namespace App\Enums;

enum UserTitleEnum: string
{
    case DR = 'dr';
    case PR = 'pr';
    case MR = 'mr';
    case MME = 'mme';
    case MLLE = 'mlle';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
