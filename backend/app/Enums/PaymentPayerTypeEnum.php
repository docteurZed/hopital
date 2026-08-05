<?php

namespace App\Enums;

enum PaymentPayerTypeEnum: string
{
    case PATIENT = 'patient';
    case INSURANCE = 'insurance';
    case OTHER = 'other';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
