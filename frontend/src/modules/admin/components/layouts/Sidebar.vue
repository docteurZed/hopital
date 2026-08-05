<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { LayoutDashboard, LogOut, Users, Building2, GalleryVerticalEnd, ChevronDown, Cake, ShieldAlert, Layers, Cog, Banknote, ClipboardList, Clock3, Activity, ShieldQuestion, Pill } from 'lucide-vue-next'
import {
    Avatar,
    AvatarFallback,
    Logo,
} from '@/components'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'

const router = useRouter()
const route = useRoute()

const props = defineProps<{
    mobileOpen: boolean
    sidebarOpen: boolean
}>()

const emit = defineEmits(['close', 'toggle-sidebar'])

interface NavItem {
    name: string
    routeName: string
    icon: any
    permission?: string | string[]
}

// Une entrée peut être :
// - un item libre : { type: 'item', ...NavItem }
// - un groupe repliable : { type: 'group', key, name, items }
type NavEntry =
    | ({ type: 'item' } & NavItem)
    | { type: 'group'; key: string; name: string; items: NavItem[] }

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
            {
                name: 'Constantes médicales',
                routeName: 'admin.constantes',
                icon: Activity,
                permission: PermissionEnum.VIEW_CONSTANTES,
            },
            {
                name: 'Informations médicales',
                routeName: 'admin.medical-infos',
                icon: ShieldQuestion,
                permission: PermissionEnum.VIEW_MEDICAL_INFOS,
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
                name: 'Consultations',
                routeName: 'admin.consultations',
                icon: ClipboardList,
                permission: PermissionEnum.VIEW_VISITS,
            },
            {
                name: 'Laboratoire',
                routeName: 'admin.laboratory.requests',
                icon: ClipboardList,
                permission: PermissionEnum.VIEW_VISITS,
            },
            {
                name: 'Imagerie',
                routeName: 'admin.imaging.requests',
                icon: ClipboardList,
                permission: PermissionEnum.VIEW_VISITS,
            },
            {
                name: 'Soins',
                routeName: 'admin.care.executions',
                icon: ClipboardList,
                permission: PermissionEnum.VIEW_VISITS,
            },
            {
                name: 'Pharmacie',
                routeName: 'admin.pharmacy.prescriptions',
                icon: ClipboardList,
                permission: PermissionEnum.VIEW_VISITS,
            },
            {
                name: 'Ordres',
                routeName: 'admin.orders',
                icon: ClipboardList,
                permission: PermissionEnum.VIEW_VISITS,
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
                permission: PermissionEnum.VIEW_VISITS,
            },
            {
                name: 'Paiements',
                routeName: 'admin.billing.payments',
                icon: Banknote,
                permission: PermissionEnum.VIEW_VISITS,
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
            {
                name: 'Médicaments',
                routeName: 'admin.medications',
                icon: Pill,
                permission: PermissionEnum.VIEW_VISITS,
            },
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
]

// état d'ouverture par groupe — tous ouverts par défaut
const openGroups = reactive<Record<string, boolean>>(
    Object.fromEntries(
        navEntries
            .filter((e): e is Extract<NavEntry, { type: 'group' }> => e.type === 'group')
            .map((g) => [g.key, true]),
    ),
)

const toggleGroup = (key: string) => {
    openGroups[key] = !openGroups[key]
}

const auth = useAuthStore()

function hasPermission(permission?: string | string[]) {
    if (!permission) return true
    if (Array.isArray(permission)) return auth.hasAny(permission)
    return auth.can(permission)
}

function isItemVisible(item: NavItem) {
    return hasPermission(item.permission)
}

function isGroupVisible(entry: NavEntry) {
    if (entry.type !== 'group') return false
    return entry.items.some((it) => isItemVisible(it))
}

function entryKey(entry: NavEntry) {
    return entry.type === 'group' ? entry.key : entry.routeName
}

function groupKey(entry: NavEntry) {
    return entry.type === 'group' ? entry.key : ''
}

function groupItems(entry: NavEntry) {
    return entry.type === 'group' ? entry.items : []
}


const handleNav = (routeName: string) => {
    router.push({ name: routeName })
    emit('close')
}

function roleLabel(roleName: string) {
    return roleName
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase())
}
</script>

<template>
    <aside
        class="fixed lg:relative z-40 flex flex-col h-full bg-muted border-r border-border transition-all duration-300"
        :class="[
            props.sidebarOpen ? 'w-64' : 'w-[72px]',
            props.mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        ]">
        <!-- top glow -->
        <div class="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-primary to-transparent" />

        <!-- Logo -->
        <div class="flex items-center gap-3 px-4 py-5 border-b border-border h-20"
            :class="props.sidebarOpen ? 'justify-between' : 'justify-center'">
            <div v-if="props.sidebarOpen" class="flex items-center gap-3 min-w-0">
                <div class="relative flex-shrink-0">
                    <Logo route-name="admin.dashboard" />
                </div>
            </div>

            <div v-else class="relative flex-shrink-0">
                <RouterLink class="w-9 h-9 flex items-center justify-center" :to="{ name: 'admin.dashboard' }">
                    <img src="/img/logo/logo.png" alt="CMS ST AUGUSTIN" class="w-8 h-8" />
                </RouterLink>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 py-4 px-3 space-y-3 overflow-y-auto scrollbar-none">
            <template v-for="entry in navEntries" :key="entryKey(entry)">

                <!-- ===== Item libre (pas de groupe) ===== -->
                <button v-if="entry.type === 'item' && isItemVisible(entry)"
                    class="w-full flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-200 group relative cursor-pointer"
                    :class="[
                        route.name === entry.routeName
                            ? 'bg-primary/10 text-primary shadow-inner'
                            : 'text-muted-foreground hover:bg-card/40 hover:text-foreground',

                        !props.sidebarOpen ? 'justify-center' : '',
                    ]" @click="handleNav(entry.routeName)">
                    <div v-if="route.name === entry.routeName"
                        class="absolute left-0 top-1/2 -translate-y-1/2 w-0.5 h-5 bg-primary rounded-r-full" />

                    <div class="relative flex-shrink-0">
                        <component :is="entry.icon" class="w-4 h-4" />
                    </div>

                    <template v-if="props.sidebarOpen">
                        <span class="truncate">{{ entry.name }}</span>
                    </template>

                    <div v-if="!props.sidebarOpen"
                        class="absolute left-full ml-3 px-2.5 py-1.5 bg-primary text-white text-xs font-medium rounded-lg border border-border whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none z-60 shadow-xl">
                        {{ entry.name }}
                        <div
                            class="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-1 w-2 h-2 bg-primary border-l border-b border-border rotate-45" />
                    </div>
                </button>

                <!-- ===== Groupe repliable ===== -->
                <div v-else-if="isGroupVisible(entry)">
                    <button v-if="props.sidebarOpen"
                        class="w-full flex items-center justify-between px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-muted-foreground/70 hover:text-foreground transition-colors cursor-pointer select-none"
                        @click="toggleGroup(groupKey(entry))">
                        <span class="truncate">{{ entry.name }}</span>
                        <ChevronDown class="w-3.5 h-3.5 flex-shrink-0 transition-transform duration-300 ease-in-out"
                            :class="openGroups[groupKey(entry)] ? 'rotate-0' : '-rotate-90'" />
                    </button>

                    <div class="grid transition-[grid-template-rows] duration-300 ease-in-out"
                        :class="(props.sidebarOpen ? openGroups[groupKey(entry)] : true) ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                        <div class="overflow-hidden">
                            <div class="space-y-1 pt-1">
                                <template v-for="item in groupItems(entry)" :key="item.routeName">
                                    <button v-if="isItemVisible(item)"
                                        class="w-full flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-200 group relative cursor-pointer"
                                        :class="[
                                            route.name === item.routeName
                                                ? 'bg-primary/10 text-primary shadow-inner'
                                                : 'text-muted-foreground hover:bg-card/40 hover:text-foreground',

                                            !props.sidebarOpen ? 'justify-center' : '',
                                        ]" @click="handleNav(item.routeName)">
                                        <div v-if="route.name === item.routeName"
                                            class="absolute left-0 top-1/2 -translate-y-1/2 w-0.5 h-5 bg-primary rounded-r-full" />

                                        <div class="relative flex-shrink-0">
                                            <component :is="item.icon" class="w-4 h-4" />
                                        </div>

                                        <template v-if="props.sidebarOpen">
                                            <span class="truncate">{{ item.name }}</span>
                                        </template>

                                        <div v-if="!props.sidebarOpen"
                                            class="absolute left-full ml-3 px-2.5 py-1.5 bg-primary text-white text-xs font-medium rounded-lg border border-border whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none z-60 shadow-xl">
                                            {{ item.name }}
                                            <div
                                                class="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-1 w-2 h-2 bg-primary border-l border-b border-border rotate-45" />
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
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
            <div class="flex items-center gap-3 rounded-xl p-2.5 hover:bg-card/40 transition-colors cursor-pointer"
                :class="!props.sidebarOpen ? 'justify-center' : ''" @click="handleNav('admin.profile')">
                <Avatar class="cursor-pointer w-8 h-8">
                    <AvatarFallback
                        class="bg-gradient-to-br from-primary to-secondary flex items-center justify-center text-xs font-bold text-white">
                        {{ auth.user?.initials }}
                    </AvatarFallback>
                </Avatar>

                <div v-if="props.sidebarOpen" class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-foreground truncate leading-none">
                        {{ auth.user?.full_name }}
                    </p>

                    <p class="text-[10px] font-semibold text-muted-foreground mt-0.5 truncate uppercase">
                        {{ roleLabel(auth.user?.role) }}
                    </p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Logout dialog -->
    
</template>