<?php

namespace App\Enums;

enum OrderStatusEnum: string
{
    case DRAFT = 'draft';
    case REQUESTED = 'requested';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
