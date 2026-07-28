<?php

namespace App\Enums;

enum MaritalStatusEnum: string
{
    case CELIBATAIRE = 'celibataire';
    case MARIE = 'marie';
    case VEUF = 'veuf';
    case DIVORCE = 'divorce';
    case AUTRE = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::CELIBATAIRE => 'Célibataire',
            self::MARIE => 'Marié(e)',
            self::VEUF => 'Veuf/Veuve',
            self::DIVORCE => 'Divorcé(e)',
            self::AUTRE => 'Autre',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
