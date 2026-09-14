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

    case VIEW_BILLINGS = 'voir les factures';
    case CREATE_BILLINGS = 'émettre les factures';
    case CANCEL_BILLINGS = 'annuler les factures';
    case RECORD_PAYMENTS = 'encaisser les paiements';

    case MANAGE_CASH_SESSIONS = 'gérer sa caisse';
    case RECEIVE_CASH_REMITTANCES = 'réceptionner les versements de caisse';
    case VIEW_ACCOUNTING = 'voir la comptabilité centrale';

    case VIEW_LABORATORY = 'voir le laboratoire';
    case CREATE_LABORATORY = 'saisir les analyses';
    case VALIDATE_LABORATORY_RESULTS = 'valider les résultats de laboratoire';

    case VIEW_IMAGING = 'voir l\'imagerie';
    case CREATE_IMAGING = 'saisir les comptes-rendus d\'imagerie';
    case VALIDATE_IMAGING_REPORTS = 'valider les comptes-rendus d\'imagerie';

    case VIEW_CARE = 'voir les soins';
    case CREATE_CARE = 'réaliser les soins';

    case VIEW_HOSPITALIZATIONS = 'voir les hospitalisations';
    case MANAGE_HOSPITALIZATIONS = 'gérer les hospitalisations';

    case VIEW_PHARMACY_STOCK = 'voir le stock pharmacie';
    case MANAGE_PHARMACY_STOCK = 'gérer le stock pharmacie';
    case DISPENSE_MEDICATIONS = 'dispenser les médicaments';

    case VIEW_CONSUMABLES = 'voir les consommables';
    case CREATE_CONSUMABLES = 'créer les consommables';
    case UPDATE_CONSUMABLES = 'modifier les consommables';
    case DELETE_CONSUMABLES = 'supprimer les consommables';
    case MANAGE_CONSUMABLE_STOCK = 'gérer le stock de consommables';
    case ISSUE_CONSUMABLES = 'délivrer des consommables';

    case VIEW_MEDICATION_CATEGORIES = 'voir les catégories de médicaments';
    case CREATE_MEDICATION_CATEGORIES = 'créer les catégories de médicaments';
    case UPDATE_MEDICATION_CATEGORIES = 'modifier les catégories de médicaments';
    case DELETE_MEDICATION_CATEGORIES = 'supprimer les catégories de médicaments';

    case VIEW_MEDICATION_DCIS = 'voir les DCIs de médicaments';
    case CREATE_MEDICATION_DCIS = 'créer les DCIs de médicaments';
    case UPDATE_MEDICATION_DCIS = 'modifier les DCIs de médicaments';
    case DELETE_MEDICATION_DCIS = 'supprimer les DCIs de médicaments';

    case VIEW_MEDICATION_FORMS = 'voir les formes de médicaments';
    case CREATE_MEDICATION_FORMS = 'créer les formes de médicaments';
    case UPDATE_MEDICATION_FORMS = 'modifier les formes de médicaments';
    case DELETE_MEDICATION_FORMS = 'supprimer les formes de médicaments';

    case VIEW_MEDICATION_ROUTES = 'voir les voies d\'administration des médicaments';
    case CREATE_MEDICATION_ROUTES = 'créer les voies d\'administration des médicaments';
    case UPDATE_MEDICATION_ROUTES = 'modifier les voies d\'administration des médicaments';
    case DELETE_MEDICATION_ROUTES = 'supprimer les voies d\'administration des médicaments';

    case VIEW_MEDICATIONS = 'voir les médicaments';
    case CREATE_MEDICATIONS = 'créer les médicaments';
    case UPDATE_MEDICATIONS = 'modifier les médicaments';
    case DELETE_MEDICATIONS = 'supprimer les médicaments';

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

            // Facturation et paiements : reserve a la caisse/comptabilite, jamais au personnel soignant
            self::VIEW_BILLINGS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::SECRETAIRE,
            ],

            self::CREATE_BILLINGS,
            self::CANCEL_BILLINGS,
            self::RECORD_PAYMENTS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
            ],

            // Caisse : tout profil susceptible d'encaisser du liquide ouvre/cloture sa propre
            // session (caissier, mais aussi infirmier/sage-femme en garde de nuit sans caissier
            // present) ; seule la comptabilite receptionne le versement en fin de service
            self::MANAGE_CASH_SESSIONS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::SECRETAIRE,
            ],

            self::RECEIVE_CASH_REMITTANCES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::COMPTABLE,
            ],

            self::VIEW_ACCOUNTING => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::COMPTABLE,
                RoleEnum::DIRECTION,
            ],

            // Laboratoire : le prelevement/la saisie peuvent etre faits par tout le personnel de
            // soin habilite, mais la validation finale (double controle) reste au laborantin
            self::VIEW_LABORATORY,
            self::CREATE_LABORATORY => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::LABORANTIN,
            ],

            self::VALIDATE_LABORATORY_RESULTS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::LABORANTIN,
            ],

            // Imagerie : meme logique, la validation du compte-rendu reste au technicien radio
            self::VIEW_IMAGING,
            self::CREATE_IMAGING => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::TECHNICIEN_RADIO,
            ],

            self::VALIDATE_IMAGING_REPORTS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::TECHNICIEN_RADIO,
            ],

            self::VIEW_CARE,
            self::CREATE_CARE => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
            ],

            self::VIEW_HOSPITALIZATIONS,
            self::MANAGE_HOSPITALIZATIONS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
            ],

            // Pharmacie : la dispensation reste reservee au pharmacien (double controle sur le
            // medicament delivre), la vue du stock peut aussi servir au medecin prescripteur
            self::VIEW_PHARMACY_STOCK => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
                RoleEnum::MEDECIN,
            ],

            self::MANAGE_PHARMACY_STOCK,
            self::DISPENSE_MEDICATIONS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
            ],

            // Consommables : catalogue/stock geres par la pharmacie, mais la delivrance au lit
            // du patient se fait par le personnel de soin qui les utilise reellement
            self::VIEW_CONSUMABLES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
            ],

            self::CREATE_CONSUMABLES,
            self::UPDATE_CONSUMABLES,
            self::DELETE_CONSUMABLES,
            self::MANAGE_CONSUMABLE_STOCK => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
            ],

            self::ISSUE_CONSUMABLES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
            ],

            // Gestion des catégories de médicaments
            self::VIEW_MEDICATION_CATEGORIES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::SECRETAIRE,
                RoleEnum::STAGIAIRE,
                RoleEnum::PHARMACIEN,
            ],

            self::CREATE_MEDICATION_CATEGORIES,
            self::UPDATE_MEDICATION_CATEGORIES,
            self::DELETE_MEDICATION_CATEGORIES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
            ],

            // Gestion des DCIs de médicaments
            self::VIEW_MEDICATION_DCIS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::SECRETAIRE,
                RoleEnum::STAGIAIRE,
                RoleEnum::PHARMACIEN,
            ],

            self::CREATE_MEDICATION_DCIS,
            self::UPDATE_MEDICATION_DCIS,
            self::DELETE_MEDICATION_DCIS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
            ],

            // Gestion des formes de médicaments
            self::VIEW_MEDICATION_FORMS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::SECRETAIRE,
                RoleEnum::STAGIAIRE,
                RoleEnum::PHARMACIEN,
            ],

            self::CREATE_MEDICATION_FORMS,
            self::UPDATE_MEDICATION_FORMS,
            self::DELETE_MEDICATION_FORMS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
            ],

            // Gestion des voies d'administration
            self::VIEW_MEDICATION_ROUTES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::SECRETAIRE,
                RoleEnum::STAGIAIRE,
                RoleEnum::PHARMACIEN,
            ],

            self::CREATE_MEDICATION_ROUTES,
            self::UPDATE_MEDICATION_ROUTES,
            self::DELETE_MEDICATION_ROUTES => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
            ],

            // Gestion des médicaments
            self::VIEW_MEDICATIONS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::MEDECIN,
                RoleEnum::INFIRMIER,
                RoleEnum::SAGE_FEMME,
                RoleEnum::CAISSIER,
                RoleEnum::COMPTABLE,
                RoleEnum::SECRETAIRE,
                RoleEnum::STAGIAIRE,
                RoleEnum::PHARMACIEN,
            ],

            self::CREATE_MEDICATIONS,
            self::UPDATE_MEDICATIONS,
            self::DELETE_MEDICATIONS => [
                RoleEnum::SUPER_ADMINISTRATEUR,
                RoleEnum::ADMINISTRATEUR,
                RoleEnum::PHARMACIEN,
            ],
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
