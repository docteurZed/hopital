<script setup lang="ts">
import { reactive } from 'vue'
import { useRouter } from 'vue-router'
import {
    LayoutDashboard,
    Users,
    Building2,
    Cake,
    ShieldAlert,
    Layers,
    Cog,
    Banknote,
    BedDouble,
    ClipboardList,
    Clock3,
    Activity,
    ShieldQuestion,
    Pill,
    ChartBarStacked,
    GlassWater,
    PillBottle,
    Tablets,
    Route,
} from 'lucide-vue-next'
import { Avatar, AvatarFallback, Logo } from '@/components'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'
import SidebarNavEntry from './SidebarNavEntry.vue'

const router = useRouter()

const props = defineProps<{
    mobileOpen: boolean
    sidebarOpen: boolean
}>()

const emit = defineEmits(['close', 'toggle-sidebar'])

interface NavItem {
    type?: 'item'
    name: string
    routeName: string
    icon: any
    permission?: string | string[]
}

// Une entrée peut être :
// - un item libre : { type?: 'item', ...NavItem }
// - un groupe repliable : { type: 'group', key, name, items }
type NavEntry = NavItem | { type: 'group'; key: string; name: string; items: NavEntry[] }

const navEntries: NavEntry[] = [
    // Item libre
    {
        type: 'item',
        name: 'Tableau de bord',
        routeName: 'admin.dashboard',
        icon: LayoutDashboard,
    },

    {
        type: 'group',
        key: 'parametres',
        name: 'Paramètres',
        items: [
            {
                name: 'Généraux',
                routeName: 'admin.settings',
                icon: Cog,
                permission: PermissionEnum.VIEW_SETTINGS,
            },
            {
                name: 'Jours fériés',
                routeName: 'admin.holidays',
                icon: Cake,
                permission: PermissionEnum.VIEW_HOLIDAYS,
            },
        ],
    },
    {
        type: 'group',
        key: 'patients',
        name: 'Patients',
        items: [
            {
                name: 'Patients',
                routeName: 'admin.patients',
                icon: Users,
                permission: PermissionEnum.VIEW_PATIENTS,
            },
            {
                name: 'Passages',
                routeName: 'admin.visits',
                icon: ClipboardList,
                permission: PermissionEnum.VIEW_VISITS,
            },
        ],
    },

    {
        type: 'group',
        key: 'prise_en_charge',
        name: 'Prise en charge',
        items: [
            {
                name: 'Admission',
                routeName: 'admin.admission',
                icon: Clock3,
                permission: PermissionEnum.CREATE_VISITS,
            },
            {
                type: 'group',
                key: 'prise_en_charge.consultations',
                name: 'Consultations',
                items: [
                    {
                        name: 'Liste d’attente',
                        routeName: 'admin.clinical.consultations.queue',
                        icon: Clock3,
                        permission: PermissionEnum.VIEW_CONSULTATIONS,
                    },
                    {
                        name: 'Consultations',
                        routeName: 'admin.consultations',
                        icon: Activity,
                        permission: PermissionEnum.VIEW_CONSULTATIONS,
                    },
                    {
                        type: 'group',
                        key: 'prise_en_charge.consultations.settings',
                        name: 'Paramètres',
                        items: [
                            {
                                name: 'Constantes médicales',
                                routeName: 'admin.constantes',
                                icon: Activity,
                                permission: PermissionEnum.VIEW_CONSTANTES,
                            },
                            {
                                name: 'Informations médicales',
                                routeName: 'admin.medical-infos',
                                icon: ShieldAlert,
                                permission: PermissionEnum.VIEW_MEDICAL_INFOS,
                            },
                            {
                                name: 'Modèles de consultation',
                                routeName: 'admin.consultations.templates',
                                icon: ClipboardList,
                                permission: PermissionEnum.UPDATE_SETTINGS,
                            },
                        ],
                    },
                ],
            },
            {
                type: 'group',
                key: 'prise_en_charge.laboratory',
                name: 'Laboratoire',
                items: [
                    {
                        name: 'Prélèvements à faire',
                        routeName: 'admin.clinical.laboratory.queue',
                        icon: Clock3,
                        permission: PermissionEnum.VIEW_LABORATORY,
                    },
                    {
                        name: 'Prélèvements',
                        routeName: 'admin.laboratory.specimens',
                        icon: GlassWater,
                        permission: PermissionEnum.VIEW_LABORATORY,
                    },
                    {
                        name: 'Analyses à réaliser',
                        routeName: 'admin.clinical.laboratory.analysis-queue',
                        icon: ChartBarStacked,
                        permission: PermissionEnum.VIEW_LABORATORY,
                    },
                    {
                        name: 'Résultats',
                        routeName: 'admin.laboratory.results',
                        icon: ChartBarStacked,
                        permission: PermissionEnum.VIEW_LABORATORY,
                    },
                    {
                        type: 'group',
                        key: 'prise_en_charge.laboratory.settings',
                        name: 'Paramètres',
                        items: [
                            {
                                name: 'Paramètres d’examens',
                                routeName: 'admin.laboratory.exam-parameters',
                                icon: ChartBarStacked,
                                permission: PermissionEnum.VIEW_PRESTATIONS,
                            },
                        ],
                    },
                ],
            },
            {
                type: 'group',
                key: 'prise_en_charge.imaging',
                name: 'Imagerie',
                items: [
                    {
                        name: 'Examens à réaliser',
                        routeName: 'admin.clinical.imaging.queue',
                        icon: Clock3,
                        permission: PermissionEnum.VIEW_IMAGING,
                    },
                    {
                        name: 'Comptes-rendus',
                        routeName: 'admin.imaging.reports',
                        icon: ShieldQuestion,
                        permission: PermissionEnum.VIEW_IMAGING,
                    },
                    {
                        type: 'group',
                        key: 'prise_en_charge.imaging.settings',
                        name: 'Paramètres',
                        items: [
                            {
                                name: 'Paramètres d’examens',
                                routeName: 'admin.imaging.exam-parameters',
                                icon: ChartBarStacked,
                                permission: PermissionEnum.VIEW_PRESTATIONS,
                            },
                        ],
                    },
                ],
            },
            {
                type: 'group',
                key: 'prise_en_charge.care',
                name: 'Soins',
                items: [
                    {
                        name: 'Liste d’attente',
                        routeName: 'admin.clinical.care.queue',
                        icon: Clock3,
                        permission: PermissionEnum.VIEW_CARE,
                    },
                    {
                        name: 'Historique des soins',
                        routeName: 'admin.care.executions',
                        icon: ClipboardList,
                        permission: PermissionEnum.VIEW_CARE,
                    },
                    {
                        type: 'group',
                        key: 'prise_en_charge.care.settings',
                        name: 'Paramètres',
                        items: [
                            {
                                name: 'Modèles de soins',
                                routeName: 'admin.care.templates',
                                icon: ClipboardList,
                                permission: PermissionEnum.UPDATE_SETTINGS,
                            },
                        ],
                    },
                ],
            },
            {
                type: 'group',
                key: 'prise_en_charge.hospitalizations',
                name: 'Hospitalisations',
                items: [
                    {
                        name: 'Séjours à gérer',
                        routeName: 'admin.clinical.hospitalizations.queue',
                        icon: Building2,
                        permission: PermissionEnum.VIEW_HOSPITALIZATIONS,
                    },
                    {
                        name: 'Chambres et lits',
                        routeName: 'admin.hospitalizations.configuration',
                        icon: BedDouble,
                        permission: PermissionEnum.MANAGE_HOSPITALIZATIONS,
                    },
                ],
            },
        ],
    },

    {
        type: 'group',
        key: 'finance',
        name: 'Finance',
        items: [
            {
                name: 'Facturation',
                routeName: 'admin.billing.bills',
                icon: Banknote,
                permission: PermissionEnum.VIEW_BILLINGS,
            },
            {
                name: 'Caisse',
                routeName: 'admin.billing.cash-sessions',
                icon: Banknote,
                permission: PermissionEnum.MANAGE_CASH_SESSIONS,
            },
            {
                name: 'Comptabilité centrale',
                routeName: 'admin.accounting',
                icon: ChartBarStacked,
                permission: PermissionEnum.VIEW_ACCOUNTING,
            },
            {
                type: 'group',
                key: 'finance.settings',
                name: 'Paramètres',
                items: [
                    {
                        name: 'Assurances',
                        routeName: 'admin.insurances',
                        icon: ShieldAlert,
                        permission: PermissionEnum.VIEW_INSURANCES,
                    },
                    {
                        name: 'Tarifs Prestations',
                        routeName: 'admin.prestation-units',
                        icon: Banknote,
                        permission: PermissionEnum.VIEW_PRESTATIONS,
                    },
                ],
            },
        ],
    },

    {
        type: 'group',
        key: 'pharmacy',
        name: 'Pharmacie',
        items: [
            {
                name: 'Délivrances',
                routeName: 'admin.pharmacy.dispensations',
                icon: PillBottle,
                permission: PermissionEnum.VIEW_VISITS,
            },
            {
                type: 'group',
                key: 'pharmacy.medications',
                name: 'Médicaments',
                items: [
                    {
                        name: 'Médicaments',
                        routeName: 'admin.medications',
                        icon: Pill,
                        permission: PermissionEnum.VIEW_MEDICATIONS,
                    },
                    {
                        name: 'Stock médicaments',
                        routeName: 'admin.pharmacy.stocks',
                        icon: ChartBarStacked,
                        permission: PermissionEnum.VIEW_PHARMACY_STOCK,
                    },
                ],
            },
            {
                type: 'group',
                key: 'pharmacy.consumables',
                name: 'Consommables',
                items: [
                    {
                        name: 'Consommables',
                        routeName: 'admin.pharmacy.consumables',
                        icon: PillBottle,
                        permission: PermissionEnum.VIEW_CONSUMABLES,
                    },
                    {
                        name: 'Stock consommables',
                        routeName: 'admin.pharmacy.consumables.stocks',
                        icon: ChartBarStacked,
                        permission: PermissionEnum.VIEW_CONSUMABLES,
                    },
                ],
            },
            {
                type: 'group',
                key: 'pharmacy.settings',
                name: 'Paramètres',
                items: [
                    {
                        name: 'Classes',
                        routeName: 'admin.medication-categories',
                        icon: PillBottle,
                        permission: PermissionEnum.VIEW_MEDICATION_CATEGORIES,
                    },
                    {
                        name: 'DCIs',
                        routeName: 'admin.medication-dcis',
                        icon: Tablets,
                        permission: PermissionEnum.VIEW_MEDICATION_DCIS,
                    },
                    {
                        name: 'Formes',
                        routeName: 'admin.medication-forms',
                        icon: GlassWater,
                        permission: PermissionEnum.VIEW_MEDICATION_FORMS,
                    },
                    {
                        name: 'Voies d\'administration',
                        routeName: 'admin.medication-routes',
                        icon: Route,
                        permission: PermissionEnum.VIEW_MEDICATION_ROUTES,
                    },
                ],
            },
        ],
    },

    {
        type: 'group',
        key: 'administration',
        name: 'Administration',
        items: [
            {
                name: 'Utilisateurs',
                routeName: 'admin.users',
                icon: Users,
                permission: PermissionEnum.VIEW_USERS,
            },
            {
                name: 'Unités',
                routeName: 'admin.units',
                icon: Building2,
                permission: PermissionEnum.VIEW_UNITS,
            },
            {
                name: 'Prestations',
                routeName: 'admin.prestations',
                icon: Layers,
                permission: PermissionEnum.VIEW_PRESTATIONS,
            },
        ],
    },
]

function collectGroupKeys(entries: NavEntry[], keys: Record<string, boolean> = {}) {
    entries.forEach((entry) => {
        if (entry.type === 'group') {
            keys[entry.key] = true
            collectGroupKeys(entry.items, keys)
        }
    })

    return keys
}

const auth = useAuthStore()
const openGroups = reactive(collectGroupKeys(navEntries))

const handleNav = (routeName: string) => {
    router.push({ name: routeName })
    emit('close')
}

function roleLabel(roleName: string) {
    return roleName.replaceAll('_', ' ').replace(/\b\w/g, (char) => char.toUpperCase())
}
</script>

<template>
    <aside
        class="fixed lg:relative z-40 flex flex-col h-full bg-muted border-r border-border transition-all duration-300"
        :class="['w-72', props.mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
    >
        <!-- top glow -->
        <div
            class="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-primary to-transparent"
        />

        <!-- Logo -->
        <div class="flex items-center justify-between gap-3 px-4 py-5 border-b border-border h-20">
            <div class="flex items-center gap-3 min-w-0">
                <div class="relative flex-shrink-0">
                    <Logo route-name="admin.dashboard" />
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 py-4 px-3 space-y-3 overflow-y-auto scrollbar-none">
            <template
                v-for="entry in navEntries"
                :key="entry.type === 'group' ? entry.key : entry.routeName"
            >
                <SidebarNavEntry
                    :entry="entry"
                    :sidebar-open="true"
                    :open-groups="openGroups"
                    @navigate="handleNav"
                />
            </template>
        </nav>

        <div class="mx-3 h-px bg-border" />

        <!-- <div class="p-3 space-y-1">
            <button
                class="w-full flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-destructive/70 hover:text-destructive hover:bg-destructive/5 transition-all group relative cursor-pointer"
                :class="!props.sidebarOpen ? 'justify-center' : ''" >
                <LogOut class="w-4 h-4 flex-shrink-0" />

                <span v-if="props.sidebarOpen"> Déconnexion </span>

                <div v-if="!props.sidebarOpen"
                    class="absolute left-full ml-3 px-2.5 py-1.5 bg-primary text-white text-xs font-medium rounded-lg border border-white/10 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none z-50 shadow-xl">
                    Déconnexion
                </div>
            </button>
        </div> -->

        <div class="border-t border-border p-3">
            <div
                class="flex items-center gap-3 rounded-xl p-2.5 hover:bg-card/40 transition-colors cursor-pointer"
                @click="handleNav('admin.profile')"
            >
                <Avatar class="cursor-pointer w-8 h-8">
                    <AvatarFallback
                        class="bg-gradient-to-br from-primary to-secondary flex items-center justify-center text-xs font-bold text-white"
                    >
                        {{ auth.user?.initials }}
                    </AvatarFallback>
                </Avatar>

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-foreground truncate leading-none">
                        {{ auth.user?.full_name }}
                    </p>

                    <p
                        class="text-[10px] font-semibold text-muted-foreground mt-0.5 truncate uppercase"
                    >
                        {{ roleLabel(auth.user?.role) }}
                    </p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Logout dialog -->
</template>
