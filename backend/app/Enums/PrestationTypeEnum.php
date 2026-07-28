<?php

namespace App\Enums;

enum PrestationTypeEnum: string
{
    case CONSULTATION = 'consultation';
    case LABORATOIRE = 'laboratoire';
    case IMAGERIE = 'imagerie';
    case SOIN = 'soin';
    case HOSPITALISATION = 'hospitalisation';
    case CHIRURGIE = 'chirurgie';
    case AUTRE = 'autre';

    public function prefix(): string
    {
        return match ($this) {
            self::CONSULTATION => 'CONS',
            self::LABORATOIRE => 'LAB',
            self::IMAGERIE => 'IMG',
            self::SOIN => 'SOIN',
            self::HOSPITALISATION => 'HOSP',
            self::CHIRURGIE => 'CHIR',
            self::AUTRE => 'AUTR',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
