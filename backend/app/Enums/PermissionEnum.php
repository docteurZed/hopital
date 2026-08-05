<?php

namespace App\Enums;

enum PermissionEnum: string
{
    case VIEW_SETTINGS = 'voir les paramètres';
    case UPDATE_SETTINGS = 'modifier les paramètres';

    case VIEW_USERS = 'voir le personnel';
    case CREATE_USERS = 'créer le personnel';
    case UPDATE_USERS = 'modifier le personnel';
    case DELETE_USERS = 'supprimer le personnel';

    case VIEW_UNITS = 'voir les unités';
    case CREATE_UNITS = 'créer les unités';
    case UPDATE_UNITS = 'modifier les unités';
    case DELETE_UNITS = 'supprimer les unités';

    case VIEW_CONSTANTES = 'voir les constantes';
    case CREATE_CONSTANTES = 'créer les constantes';
    case UPDATE_CONSTANTES = 'modifier les constantes';
    case DELETE_CONSTANTES = 'supprimer les constantes';

    case VIEW_MEDICAL_INFOS = 'voir les informations médicales';
    case CREATE_MEDICAL_INFOS = 'créer les informations médicales';
    case UPDATE_MEDICAL_INFOS = 'modifier les informations médicales';
    case DELETE_MEDICAL_INFOS = 'supprimer les informations médicales';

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

    case VIEW_CONSULTATIONS = 'voir les consultations';
    case CREATE_CONSULTATIONS = 'créer les consultations';
    case UPDATE_CONSULTATIONS = 'modifier les consultations';
    case COMPLETE_CONSULTATIONS = 'terminer les consultations';

    case VIEW_VISITS = 'voir les passages';
    case CREATE_VISITS = 'créer les passages';
    case UPDATE_VISITS = 'modifier les passages';
    case COMPLETE_VISITS = 'terminer les passages';

    case CASHIER_CREATE_VISITS = 'caissier créer passages';
    case CASHIER_VIEW_HISTORY = 'caissier voir historique';

    public function roles(): array
    {
        return match ($this) {
            // Gestion des paramètres
            self::VIEW_SETTINGS,
            self::UPDATE_SETTINGS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
            ],

            // Gestion du personnel
            self::VIEW_USERS,
            self::CREATE_USERS,
            self::UPDATE_USERS,
            self::DELETE_USERS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
            ],

            // Gestion des constantes
            self::VIEW_CONSTANTES,
            self::CREATE_CONSTANTES,
            self::UPDATE_CONSTANTES,
            self::DELETE_CONSTANTES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
            ],

            // Gestion des informations médicales
            self::VIEW_MEDICAL_INFOS,
            self::CREATE_MEDICAL_INFOS,
            self::UPDATE_MEDICAL_INFOS,
            self::DELETE_MEDICAL_INFOS => [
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

            self::VIEW_CONSULTATIONS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::SECRETAIRE,
            ],

            self::CREATE_CONSULTATIONS,
            self::UPDATE_CONSULTATIONS,
            self::COMPLETE_CONSULTATIONS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
            ],

            self::VIEW_VISITS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::LABORANTIN,
                RoleEnum::TECHNICIEN_RADIO,
                RoleEnum::PHARMACIEN,
                RoleEnum::SECRETAIRE,
            ],

            self::CREATE_VISITS,
            self::UPDATE_VISITS,
            self::COMPLETE_VISITS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::LABORANTIN,
                RoleEnum::TECHNICIEN_RADIO,
                RoleEnum::PHARMACIEN,
            ],

            self::CASHIER_CREATE_VISITS,
            self::CASHIER_VIEW_HISTORY => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
            ],
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
