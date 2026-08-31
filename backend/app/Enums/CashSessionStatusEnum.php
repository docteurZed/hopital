<?php

namespace App\Enums;

enum CashSessionStatusEnum: string
{
    case OPEN = 'open';
    case CLOSED = 'closed';
    case REMITTED = 'remitted';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
