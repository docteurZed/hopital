<?php

namespace App\Enums;

enum PaymentPolicyEnum: string
{
    case BEFORE_EXECUTION = 'before_execution';
    case AFTER_EXECUTION = 'after_execution';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
