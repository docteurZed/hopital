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
                path: 'prestation-units',
                name: admin('prestation-units'),
                component: PrestationUnits,
                meta: { title: 'Prestations', permission: PermissionEnum.VIEW_PRESTATIONS },
            },
        ],
    },
]
