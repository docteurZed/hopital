<?php

namespace App\Enums;

enum CareExecutionStatusEnum: string
{
    case PLANNED = 'planned';
    case STARTED = 'started';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
