<?php

namespace App\Enums;

enum UserResponsibilityEnum: string
{
    case HEAD        = 'head';          // Chef de service
    case DEPUTY_HEAD = 'deputy_head';   // Adjoint chef de service
    case SUPERVISOR  = 'supervisor';    // Surveillant du service
    case COORDINATOR = 'coordinator';   // Coordinateur inter-unités

    case MEMBER      = 'member';        // Membre ordinaire (défaut)

    case INTERN      = 'intern';        // Interne
    case RESIDENT    = 'resident';      // Résident DES (spécialisation)
    case OBSERVER    = 'observer';      // Observateur — aucun acte

    public function rank(): int
    {
        return match($this) {
            self::HEAD        => 1,
            self::DEPUTY_HEAD => 2,
            self::SUPERVISOR  => 3,
            self::COORDINATOR => 4,
            self::MEMBER      => 5,
            self::RESIDENT    => 6,
            self::INTERN      => 7,
            self::OBSERVER    => 8,
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
