<?php

namespace App\Enums;

enum LaboratorySpecimenStatusEnum: string
{
    case COLLECTED = 'collected';
    case RECEIVED = 'received';
    case IN_ANALYSIS = 'in_analysis';
    case COMPLETED = 'completed';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
