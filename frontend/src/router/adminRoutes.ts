import {
    Dashboard,
    Profile,
    Users,
    UserCreate,
    UserEdit,
    UserView,
    Units,
    Prestations,
    Insurances,
    Holidays,
    PrestationCreate,
    PrestationEdit,
    UnitCreate,
    UnitEdit,
    Settings,
    PrestationUnits,
    Patients,
    PatientCreate,
    PatientView,
    PatientEdit,
    Admission,
    Bills,
    CareExecutions,
    Consultations,
    Dispensations,
    ImagingReports,
    ImagingRequests,
    LaboratoryRequests,
    LaboratoryResults,
    LaboratorySpecimens,
    Orders,
    Payments,
    Prescriptions,
    Stocks,
    VisitView,
    Visits,
    MedicalInfos,
    Constantes,
    Medications,
    MedicationStrengths,
    MedicationPrices,
} from '@/modules/admin'
import { PermissionEnum, Role } from '@/types'

const admin = (route: string) => `admin.${route}`

export default [
    {
        path: '/admin',
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                component: Dashboard,
                meta: { title: 'Tableau de bord' },
            },
            {
                path: 'dashboard',
                name: admin('dashboard'),
                component: Dashboard,
                meta: { title: 'Tableau de bord' },
            },

            {
                path: 'settings',
                name: admin('settings'),
                component: Settings,
                meta: { title: 'Paramètres' },
            },

            {
                path: 'medical-infos',
                name: admin('medical-infos'),
                component: MedicalInfos,
                meta: { title: 'Informations médicales', permission: PermissionEnum.VIEW_MEDICAL_INFOS },
            },

            {
                path: 'users',
                name: admin('users'),
                component: Users,
                meta: { title: 'Personnels', permission: PermissionEnum.VIEW_USERS },
            },
            {
                path: 'users/create',
                name: admin('users.create'),
                component: UserCreate,
                meta: { title: 'Ajouter un personnel', permission: PermissionEnum.CREATE_USERS },
            },
            {
                path: 'users/:id',
                name: admin('users.view'),
                component: UserView,
                meta: { title: 'Dossier personnel', permission: PermissionEnum.VIEW_USERS },
            },
            {
                path: 'users/:id/edit',
                name: admin('users.edit'),
                component: UserEdit,
                meta: { title: 'Modifier un personnel', permission: PermissionEnum.UPDATE_USERS },
            },

            {
                path: 'units',
                name: admin('units'),
                component: Units,
                meta: { title: 'Unités', permission: PermissionEnum.VIEW_UNITS },
            },
            {
                path: 'units/create',
                name: admin('units.create'),
                component: UnitCreate,
                meta: { title: 'Ajouter une unité', permission: PermissionEnum.CREATE_UNITS },
            },
            {
                path: 'units/:id/edit',
                name: admin('units.edit'),
                component: UnitEdit,
                meta: { title: 'Modifier une unité', permission: PermissionEnum.UPDATE_UNITS },
            },

            {
                path: 'constantes',
                name: admin('constantes'),
                component: Constantes,
                meta: { title: 'Constantes médicales', permission: PermissionEnum.VIEW_CONSTANTES },
            },

            {
                path: 'profile',
                name: admin('profile'),
                component: Profile,
                meta: { title: 'Profil' },
            },

            {
                path: 'prestations',
                name: admin('prestations'),
                component: Prestations,
                meta: { title: 'Prestations', permission: PermissionEnum.VIEW_PRESTATIONS },
            },
            {
                path: 'prestations/create',
                name: admin('prestations.create'),
                component: PrestationCreate,
                meta: { title: 'Ajouter une prestation', permission: PermissionEnum.CREATE_PRESTATIONS },
            },
            {
                path: 'prestations/:id/edit',
                name: admin('prestations.edit'),
                component: PrestationEdit,
                meta: { title: 'Modifier une prestation', permission: PermissionEnum.UPDATE_PRESTATIONS },
            },

            {
                path: 'insurances',
                name: admin('insurances'),
                component: Insurances,
                meta: { title: 'Assurances', permission: PermissionEnum.VIEW_INSURANCES },
            },

            {
                path: 'holidays',
                name: admin('holidays'),
                component: Holidays,
                meta: { title: 'Jours fériés', permission: PermissionEnum.VIEW_HOLIDAYS },
            },

            {
                path: 'medications',
                name: admin('medications'),
                component: Medications,
                meta: { title: 'Médicaments', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'medications/:id/strengths',
                name: admin('medications.strengths'),
                component: MedicationStrengths,
                meta: { title: 'Dosages', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'medications/:id/prices',
                name: admin('medications.prices'),
                component: MedicationPrices,
                meta: { title: 'Tarification', permission: PermissionEnum.VIEW_VISITS },
            },

            {
                path: 'prestation-units',
                name: admin('prestation-units'),
                component: PrestationUnits,
                meta: { title: 'Prestations', permission: PermissionEnum.VIEW_PRESTATIONS },
            },

            {
                path: 'patients',
                name: admin('patients'),
                component: Patients,
                meta: { title: 'Patients', permission: PermissionEnum.VIEW_PATIENTS },
            },
            {
                path: 'patients/create',
                name: admin('patients.create'),
                component: PatientCreate,
                meta: { title: 'Ajouter un patient', permission: PermissionEnum.CREATE_PATIENTS },
            },
            {
                path: 'patients/:id',
                name: admin('patients.view'),
                component: PatientView,
                meta: { title: 'Dossier patient', permission: PermissionEnum.VIEW_PATIENTS },
            },
            {
                path: 'patients/:id/edit',
                name: admin('patients.edit'),
                component: PatientEdit,
                meta: { title: 'Modifier un patient', permission: PermissionEnum.UPDATE_PATIENTS },
            },

            {
                path: 'admission',
                name: admin('admission'),
                component: Admission,
                meta: { title: 'Admission', permission: PermissionEnum.CREATE_VISITS },
            },
            {
                path: 'visits',
                name: admin('visits'),
                component: Visits,
                meta: { title: 'Passages', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'visits/:id',
                name: admin('visits.view'),
                component: VisitView,
                meta: { title: 'Détails passage', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'orders',
                name: admin('orders'),
                component: Orders,
                meta: { title: 'Ordres', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'consultations',
                name: admin('consultations'),
                component: Consultations,
                meta: { title: 'Consultations', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'laboratory/requests',
                name: admin('laboratory.requests'),
                component: LaboratoryRequests,
                meta: { title: 'Laboratoire - Demandes', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'laboratory/specimens',
                name: admin('laboratory.specimens'),
                component: LaboratorySpecimens,
                meta: { title: 'Laboratoire - Prélèvements', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'laboratory/results',
                name: admin('laboratory.results'),
                component: LaboratoryResults,
                meta: { title: 'Laboratoire - Résultats', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'imaging/requests',
                name: admin('imaging.requests'),
                component: ImagingRequests,
                meta: { title: 'Imagerie - Demandes', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'imaging/reports',
                name: admin('imaging.reports'),
                component: ImagingReports,
                meta: { title: 'Imagerie - Rapports', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'care/executions',
                name: admin('care.executions'),
                component: CareExecutions,
                meta: { title: 'Soins', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'pharmacy/prescriptions',
                name: admin('pharmacy.prescriptions'),
                component: Prescriptions,
                meta: { title: 'Pharmacie - Prescriptions', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'pharmacy/dispensations',
                name: admin('pharmacy.dispensations'),
                component: Dispensations,
                meta: { title: 'Pharmacie - Dispensations', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'pharmacy/stocks',
                name: admin('pharmacy.stocks'),
                component: Stocks,
                meta: { title: 'Pharmacie - Stocks', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'billing/bills',
                name: admin('billing.bills'),
                component: Bills,
                meta: { title: 'Facturation - Factures', permission: PermissionEnum.VIEW_VISITS },
            },
            {
                path: 'billing/payments',
                name: admin('billing.payments'),
                component: Payments,
                meta: { title: 'Finance - Paiements', permission: PermissionEnum.VIEW_VISITS },
            },
        ],
    },
]
