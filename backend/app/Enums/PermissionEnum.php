<?php

namespace App\Enums;

enum PermissionEnum: string
{
    case VIEW_USERS = 'voir le personnel';
    case CREATE_USERS = 'créer le personnel';
    case UPDATE_USERS = 'modifier le personnel';
    case DELETE_USERS = 'supprimer le personnel';

    case VIEW_UNITS = 'voir les unités';
    case CREATE_UNITS = 'créer les unités';
    case UPDATE_UNITS = 'modifier les unités';
    case DELETE_UNITS = 'supprimer les unités';

    case VIEW_PRESTATIONS = 'voir les prestations';
    case CREATE_PRESTATIONS = 'créer les prestations';
    case UPDATE_PRESTATIONS = 'modifier les prestations';
    case DELETE_PRESTATIONS = 'supprimer les prestations';

    case VIEW_INSURANCES = 'voir les assurances';
    case CREATE_INSURANCES = 'créer les assurances';
    case UPDATE_INSURANCES = 'modifier les assurances';
    case DELETE_INSURANCES = 'supprimer les assurances';

    case VIEW_HOLIDAYS = 'voir les jours fériés';
    case CREATE_HOLIDAYS = 'créer les jours fériés';
    case UPDATE_HOLIDAYS = 'modifier les jours fériés';
    case DELETE_HOLIDAYS = 'supprimer les jours fériés';

    case MANAGE_PRESTATION_PRICES = 'gérer les tarifs des prestations';

    case VIEW_PATIENTS = 'voir les patients';
    case CREATE_PATIENTS = 'créer les patients';
    case UPDATE_PATIENTS = 'modifier les patients';
    case DELETE_PATIENTS = 'supprimer les patients';

    public function roles(): array
    {
        return match ($this) {
            // Gestion du personnel
            self::VIEW_USERS,
            self::CREATE_USERS,
            self::UPDATE_USERS,
            self::DELETE_USERS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
            ],

            // Gestion des unités
            self::CREATE_UNITS,
            self::UPDATE_UNITS,
            self::DELETE_UNITS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
            ],

            // Prestations
            self::VIEW_PRESTATIONS,
            self::VIEW_UNITS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::SECRETAIRE,
            ],

            self::CREATE_PRESTATIONS,
            self::UPDATE_PRESTATIONS,
            self::DELETE_PRESTATIONS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
            ],

            // Assurances
            self::VIEW_INSURANCES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
            ],

            self::CREATE_INSURANCES,
            self::UPDATE_INSURANCES,
            self::DELETE_INSURANCES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
            ],

            // Jours fériés
            self::VIEW_HOLIDAYS,
            self::CREATE_HOLIDAYS,
            self::UPDATE_HOLIDAYS,
            self::DELETE_HOLIDAYS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
            ],

            self::MANAGE_PRESTATION_PRICES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::COMPTABLE,
            ],

            // Gestion des patients
            self::VIEW_PATIENTS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::SECRETAIRE,
                RoleEnum::STAGIAIRE,
                RoleEnum::LABORANTIN,
                RoleEnum::TECHNICIEN_RADIO,
                RoleEnum::PHARMACIEN,
            ],

            self::CREATE_PATIENTS,
            self::UPDATE_PATIENTS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::SECRETAIRE,
            ],

            self::DELETE_PATIENTS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
            ],
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
