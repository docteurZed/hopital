<?php

namespace App\Enums;

enum OrderPriorityEnum: string
{
    case ROUTINE = 'routine';
    case URGENT = 'urgent';
    case STAT = 'stat';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
