<?php

namespace App\Enums;

enum BillingStatusEnum: string
{
    case UNPAID = 'unpaid';
    case PARTIALLY_PAID = 'partially_paid';
    case PAID = 'paid';
    case EXEMPTED = 'exempted';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
