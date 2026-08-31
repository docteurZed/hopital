<script setup lang="ts">
import { onMounted, ref } from 'vue'
import {
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Switch,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import {
    Building2,
    Eye,
    Hash,
    Logs,
    Pencil,
    Search,
    Text,
    Trash,
    Users,
    ToggleRight,
    ListPlus,
    ListMinus,
    Layers,
} from 'lucide-vue-next'
import { useUnits } from '@/composables'
import { type Units as UnitRecord, type UnitDto, PermissionEnum } from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()

const { units, loading, fetchUnits, deleteUnit, toggleUnitStatus, meta, stats, query } = useUnits()

// ------- Table state -------
const tableSearch = ref('')

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const unitToDelete = ref<UnitRecord | null>(null)
const deleting = ref(false)

// ------- Status toggle dialog -------
const statusDialogOpen = ref(false)
const unitToToggle = ref<UnitRecord | null>(null)
const togglingStatus = ref(false)

// ------- Create / Edit / View dialog -------
const unitDialogOpen = ref(false)
const selectedUnit = ref<UnitRecord | null>(null)

function typeLabel(type: string | null | undefined) {
    if (type === 'clinic') return 'Clinique'
    if (type === 'medico_technique') return 'Medico-technique'
    if (type === 'admin') return 'Administration'
    return 'Non renseigné'
}

function submitSearch() {
    const normalizedSearch = tableSearch.value.trim()

    fetchUnits({
        search: normalizedSearch,
        page: 1,
    })
}

function onSearchInput(value: string) {
    tableSearch.value = value

    if (value.trim() !== '') return

    fetchUnits({
        search: '',
        page: 1,
    })
}

function openAdd() {
    router.push({ name: 'admin.units.create' })
}

function openView(unit: UnitRecord) {
    selectedUnit.value = unit
    unitDialogOpen.value = true
}

function openEdit(unit: UnitRecord) {
    router.push({ name: 'admin.units.edit', params: { id: unit.id } })
}

function openDelete(unit: UnitRecord) {
    unitToDelete.value = unit
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    if (!unitToDelete.value) return

    deleting.value = true

    try {
        await deleteUnit(unitToDelete.value.id)
        toast.success('Unité supprimée.')
        deleteDialogOpen.value = false
        unitToDelete.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deleting.value = false
    }
}

function openToggleStatus(unit: UnitRecord) {
    unitToToggle.value = unit
    statusDialogOpen.value = true
}

async function confirmToggleStatus() {
    if (!unitToToggle.value) return

    togglingStatus.value = true

    try {
        const nextState = !unitToToggle.value.is_active
        await toggleUnitStatus(unitToToggle.value.id, nextState)
        toast.success(nextState ? 'Unité activée.' : 'Unité désactivée.')
        statusDialogOpen.value = false
        unitToToggle.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        togglingStatus.value = false
    }
}

onMounted(async () => {
    tableSearch.value = query.value.search ?? ''
    await fetchUnits()
})
</script>

<template>
    <AdminWrapper title="Unités">
        <template #actions>
            <AdminListToolbar
                :search="tableSearch"
                placeholder="Nom, matricule, type..."
                action-label="Ajouter une unité"
				:permission="PermissionEnum.CREATE_USERS"
                @update:search="onSearchInput"
                @search="submitSearch"
                @action="openAdd"
            />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1"
                >
                    <Building2 class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div
                    class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1"
                >
                    <Building2 class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-emerald-500">{{ stats.active }}</p>
                <p class="text-xs text-muted-foreground">Actives</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div
                    class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950 flex items-center justify-center mb-1"
                >
                    <Building2 class="w-4 h-4 text-rose-500" />
                </div>
                <p class="text-2xl font-bold leading-none text-rose-500">{{ stats.inactive }}</p>
                <p class="text-xs text-muted-foreground">Inactives</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Unité
                        </TableHead>
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Type
                        </TableHead>
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Membres
                        </TableHead>
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Statut
                        </TableHead>
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Actions
                        </TableHead>
                    </TableRow>
                </TableHeader>

                <TableBody>
                    <template v-if="loading">
                        <TableRow
                            v-for="i in 8"
                            :key="i"
                            class="animate-pulse border-b border-border/50"
                        >
                            <TableCell v-for="col in 6" :key="col">
                                <div
                                    class="h-4 bg-muted rounded-full"
                                    :style="{ width: Math.random() * 40 + 40 + '%' }"
                                />
                            </TableCell>
                        </TableRow>
                    </template>

                    <template v-else>
                        <TableRow
                            v-for="row in units"
                            :key="row.id"
                            class="group border-b border-border/50 hover:bg-muted/10 transition-colors"
                        >
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-8 h-8 rounded-lg bg-primary/10 dark:bg-primary/90 flex items-center justify-center"
                                    >
                                        <Building2 class="w-4 h-4 text-primary dark:text-white" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold">{{ row.name }}</p>
                                        <p class="text-[10px] text-muted-foreground">
                                            <code class="bg-muted px-1.5 py-0.5 rounded font-mono">
                                                {{ row.matricule }}
                                            </code>
                                        </p>
                                    </div>
                                </div>
                            </TableCell>

                            <TableCell class="text-sm text-muted-foreground">{{
                                typeLabel(row.type)
                            }}</TableCell>

                            <TableCell>
                                <div
                                    class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full bg-muted/40 text-xs font-medium"
                                >
                                    <Users class="w-3.5 h-3.5" />
                                    {{ row.users?.length ?? 0 }}
                                </div>
                            </TableCell>

                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <Switch
                                        :model-value="row.is_active"
                                        @update:model-value="() => openToggleStatus(row)"
                                    />
                                    <span
                                        class="text-xs font-medium"
                                        :class="
                                            row.is_active
                                                ? 'text-emerald-500'
                                                : 'text-muted-foreground'
                                        "
                                    >
                                        {{ row.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                            </TableCell>

                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button
                                        v-if="auth.can(PermissionEnum.VIEW_UNITS)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openView(row)"
                                        title="Voir"
                                    >
                                        <Eye class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.UPDATE_UNITS)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openEdit(row)"
                                        title="Modifier"
                                    >
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.DELETE_UNITS)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
                                        @click="openDelete(row)"
                                        title="Supprimer"
                                    >
                                        <Trash class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>

                        <TableRow v-if="units.length === 0">
                            <TableCell :colspan="5" class="text-center py-4 text-muted-foreground">
                                <div class="flex flex-col items-center gap-2">
                                    <div
                                        class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center"
                                    >
                                        <Search class="w-6 h-6 opacity-30" />
                                    </div>
                                    <p class="text-muted-foreground">Aucun résultat disponible</p>
                                </div>
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination
            :total="meta?.total ?? 0"
            :current-page="meta?.current_page ?? 1"
            :last-page="meta?.last_page ?? 1"
            :per-page="meta?.per_page ?? 10"
            @page-change="(page) => fetchUnits({ page })"
            @per-page-change="(perPage) => fetchUnits({ per_page: perPage, page: 1 })"
        />
    </AdminWrapper>

    <!-- Dialog unique : create / edit / view -->
    <Dialog v-model:open="unitDialogOpen">
        <DialogContent class="sm:max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base"> Details de l'unité </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Consultez les informations de l'unité.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Building2 class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Nom</p>
                        <p class="text-sm font-semibold">{{ selectedUnit?.name || '—' }}</p>
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Hash class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Matricule</p>
                        <p class="text-sm font-semibold">{{ selectedUnit?.matricule || '—' }}</p>
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Logs class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Type</p>
                        <p class="text-sm font-semibold">{{ typeLabel(selectedUnit?.type) }}</p>
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Users class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Nombre d'utilisateurs rattaches</p>
                        <p class="text-sm font-semibold">{{ selectedUnit?.users?.length ?? 0 }}</p>
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <ToggleRight class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Statut</p>
                        <p
                            class="text-sm font-semibold"
                            :class="
                                selectedUnit?.is_active ? 'text-emerald-500' : 'text-destructive'
                            "
                        >
                            {{ selectedUnit?.is_active ? 'Actif' : 'Inactif' }}
                        </p>
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Text class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Description</p>
                        <p
                            class="text-sm font-semibold"
                            :class="!selectedUnit?.description ? 'italic' : ''"
                        >
                            {{ selectedUnit?.description || 'Aucune description' }}
                        </p>
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Layers class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-muted-foreground">Prestations disponibles</p>
                        <ul
                            v-if="selectedUnit?.prestations?.length"
                            class="mt-1.5 list-disc grid grid-cols-2 gap-4"
                        >
                            <li
                                v-for="prestation in selectedUnit.prestations"
                                :key="prestation.id"
                                class="text-xs font-medium text-foreground"
                            >
                                {{ prestation.name }}
                            </li>
                        </ul>
                        <p v-else class="text-sm font-semibold italic text-muted-foreground">
                            Aucune prestation
                        </p>
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Users class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-muted-foreground">Utilisateurs</p>
                        <ul
                            v-if="selectedUnit?.users?.length"
                            class="mt-1.5 list-disc grid grid-cols-2 gap-4"
                        >
                            <li
                                v-for="user in selectedUnit.users"
                                :key="user.id"
                                class="text-xs font-medium text-foreground"
                            >
                                {{ user.full_name }}
                            </li>
                        </ul>
                        <p v-else class="text-sm font-semibold italic text-muted-foreground">
                            Aucun personnel
                        </p>
                    </div>
                </div>
            </div>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="deleteDialogOpen">
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle class="text-base">Supprimer cette unité ?</DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de supprimer
                    <span class="font-semibold text-foreground">{{ unitToDelete?.name }}</span
                    >. Cette action est irréversible.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 mt-2">
                <Button variant="outline" class="flex-1" @click="deleteDialogOpen = false"
                    >Annuler</Button
                >
                <Button
                    variant="destructive"
                    class="flex-1 gap-2"
                    @click="confirmDelete"
                    :disabled="deleting"
                >
                    <span v-if="deleting">Suppression...</span>
                    <span v-else>Supprimer</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="statusDialogOpen">
        <DialogContent class="max-w-sm">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{
                        unitToToggle?.is_active
                            ? 'Desactiver cette unite ?'
                            : 'Activer cette unite ?'
                    }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Confirmez la mise a jour du statut pour
                    <span class="font-semibold text-foreground">{{ unitToToggle?.name }}</span
                    >.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 mt-2">
                <Button variant="outline" class="flex-1" @click="statusDialogOpen = false"
                    >Annuler</Button
                >
                <Button
                    class="flex-1 gap-2"
                    @click="confirmToggleStatus"
                    :disabled="togglingStatus"
                >
                    <span v-if="togglingStatus">Traitement...</span>
                    <span v-else>{{ unitToToggle?.is_active ? 'Desactiver' : 'Activer' }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
