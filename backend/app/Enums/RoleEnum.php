<?php

namespace App\Enums;

enum RoleEnum: string
{
    case SUPER_ADMINISTRATEUR = 'super_administrateur';

    case MEDECIN = 'medecin';
    case INFIRMIER = 'infirmier';
    case SAGE_FEMME = 'sage_femme';
    case LABORANTIN = 'laborantin';
    case TECHNICIEN_RADIO = 'technicien_radio';
    case PHARMACIEN = 'pharmacien';

    case CAISSIER = 'caissier';
    case COMPTABLE = 'comptable';
    case SECRETAIRE = 'secretaire';
    case ADMINISTRATEUR = 'administrateur';
    case DIRECTION = 'direction';
    case INFORMATICIEN = 'informaticien';
    case TECHNICIEN = 'technicien';

    case STAGIAIRE = 'stagiaire';   // Interne, étudiant (filière via specialty)
    case OBSERVATEUR = 'observateur'; // Aucun acte — lecture stricte

    public function category(): string
    {
        return match($this) {
            self::SUPER_ADMINISTRATEUR => 'super_admin',

            self::MEDECIN,
            self::INFIRMIER,
            self::SAGE_FEMME,
            self::LABORANTIN,
            self::TECHNICIEN_RADIO,
            self::PHARMACIEN    => 'medical',

            self::CAISSIER,
            self::COMPTABLE,
            self::SECRETAIRE,
            self::ADMINISTRATEUR,
            self::DIRECTION,
            self::INFORMATICIEN,
            self::TECHNICIEN => 'administrative',

            self::STAGIAIRE,
            self::OBSERVATEUR   => 'trainee',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
