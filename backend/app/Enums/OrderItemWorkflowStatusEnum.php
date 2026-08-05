<?php

namespace App\Enums;

enum OrderItemWorkflowStatusEnum: string
{
    case CREATED = 'created';
    case WAITING_PAYMENT = 'waiting_payment';
    case WAITING_INSURANCE = 'waiting_insurance';
    case READY = 'ready';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
