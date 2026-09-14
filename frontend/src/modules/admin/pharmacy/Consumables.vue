<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import {
    Badge,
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
import { ConsumablesService } from '@/services'
import { PermissionEnum, type ConsumableRecord, type PaginationMeta } from '@/types'
import { useAuthStore } from '@/stores'
import { toast } from 'vue-sonner'
import { Boxes, PackageCheck, PackageX, Pencil, Search, Trash2 } from 'lucide-vue-next'

const auth = useAuthStore()
const router = useRouter()
const tableSearch = ref('')
const consumables = ref<ConsumableRecord[]>([])
const loading = ref(false)
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const stats = ref({ total: 0, active: 0, inactive: 0 })

const deleteDialogOpen = ref(false)
const consumableToDelete = ref<ConsumableRecord | null>(null)
const deleting = ref(false)

const statusDialogOpen = ref(false)
const consumableToToggle = ref<ConsumableRecord | null>(null)
const togglingStatus = ref(false)

async function fetchConsumables(page = 1, perPage = meta.value.per_page) {
    loading.value = true
    try {
        const response = await ConsumablesService.getAll({
            page,
            per_page: perPage,
            search: tableSearch.value.trim() || undefined,
        })
        consumables.value = response.data
        meta.value = response.meta
        stats.value = response.extra.stats ?? stats.value
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de charger les consommables.')
    } finally {
        loading.value = false
    }
}

function submitSearch() { fetchConsumables(1) }
function clearSearch() { tableSearch.value = ''; fetchConsumables(1) }
function onSearchInput(value: string) {
    tableSearch.value = value
    if (value.trim() === '') fetchConsumables(1)
}

function openCreate() {
    router.push({ name: 'admin.consumables.create' })
}

function openEdit(consumable: ConsumableRecord) {
    router.push({ name: 'admin.consumables.edit', params: { id: consumable.id } })
}

function openDelete(consumable: ConsumableRecord) {
    consumableToDelete.value = consumable
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    if (!consumableToDelete.value) return
    deleting.value = true
    try {
        await ConsumablesService.delete(consumableToDelete.value.id)
        toast.success('Consommable supprimé.')
        deleteDialogOpen.value = false
        consumableToDelete.value = null
        await fetchConsumables(meta.value.current_page)
    } catch {
        toast.error('Impossible de supprimer ce consommable.')
    } finally {
        deleting.value = false
    }
}

function openToggleStatus(consumable: ConsumableRecord) {
    consumableToToggle.value = consumable
    statusDialogOpen.value = true
}

async function confirmToggleStatus() {
    if (!consumableToToggle.value) return
    togglingStatus.value = true
    try {
        await ConsumablesService.toggleStatus(consumableToToggle.value.id)
        toast.success(consumableToToggle.value.is_active ? 'Consommable désactivé.' : 'Consommable activé.')
        statusDialogOpen.value = false
        consumableToToggle.value = null
        await fetchConsumables(meta.value.current_page)
    } catch {
        toast.error('Impossible de modifier le statut.')
    } finally {
        togglingStatus.value = false
    }
}

onMounted(() => fetchConsumables())
</script>

<template>
    <AdminWrapper title="Consommables">
        <template #actions>
            <AdminListToolbar :search="tableSearch" placeholder="Nom, code, catégorie..." action-label="Ajouter un consommable" :permission="PermissionEnum.CREATE_CONSUMABLES" @update:search="onSearchInput" @search="submitSearch" @clear="clearSearch" @action="openCreate" />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1"><Boxes class="w-4 h-4 text-slate-500" /></div>
                <p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1"><PackageCheck class="w-4 h-4 text-emerald-600" /></div>
                <p class="text-2xl font-bold leading-none text-emerald-500">{{ stats.active }}</p>
                <p class="text-xs text-muted-foreground">Actifs</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950 flex items-center justify-center mb-1"><PackageX class="w-4 h-4 text-rose-500" /></div>
                <p class="text-2xl font-bold leading-none text-rose-500">{{ stats.inactive }}</p>
                <p class="text-xs text-muted-foreground">Inactifs</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Consommable</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Code</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Catégorie</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Unité</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Stock</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Statut</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in Number(meta.per_page || 10)" :key="i" class="animate-pulse border-b border-border/50">
                            <TableCell v-for="col in 7" :key="col"><div class="h-4 bg-muted rounded-full" :style="{ width: Math.random() * 40 + 40 + '%' }" /></TableCell>
                        </TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="row in consumables" :key="row.id" class="group border-b border-border/50 hover:bg-muted/10 transition-colors">
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-primary/10 dark:bg-primary/90 flex items-center justify-center"><Boxes class="w-4 h-4 text-primary dark:text-white" /></div>
                                    <div><p class="text-sm font-semibold">{{ row.name }}</p></div>
                                </div>
                            </TableCell>
                            <TableCell><code class="text-xs bg-muted px-2 py-0.5 rounded font-mono text-muted-foreground">{{ row.code }}</code></TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ row.category ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ row.unit ?? '—' }}</TableCell>
                            <TableCell><Badge :variant="row.total_quantity_on_hand <= 10 ? 'destructive' : 'outline'">{{ row.total_quantity_on_hand }}</Badge></TableCell>
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <Switch v-if="auth.can(PermissionEnum.UPDATE_CONSUMABLES)" :model-value="row.is_active" @update:model-value="() => openToggleStatus(row)" />
                                    <Badge v-else :variant="row.is_active ? 'default' : 'outline'">{{ row.is_active ? 'Actif' : 'Inactif' }}</Badge>
                                    <span class="text-xs font-medium" :class="row.is_active ? 'text-emerald-500' : 'text-muted-foreground'">{{ row.is_active ? 'Actif' : 'Inactif' }}</span>
                                </div>
                            </TableCell>
                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button v-if="auth.can(PermissionEnum.UPDATE_CONSUMABLES)" variant="ghost" size="icon" class="h-8 w-8" title="Modifier" @click="openEdit(row)"><Pencil class="w-3.5 h-3.5" /></Button>
                                    <Button v-if="auth.can(PermissionEnum.DELETE_CONSUMABLES)" variant="ghost" size="icon" class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10" title="Supprimer" @click="openDelete(row)"><Trash2 class="w-3.5 h-3.5" /></Button>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="consumables.length === 0">
                            <TableCell colspan="7" class="text-center py-4 text-muted-foreground">
                                <div class="flex flex-col items-center gap-2">
                                    <div class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center"><Search class="w-6 h-6 opacity-30" /></div>
                                    <p class="text-muted-foreground">Aucun résultat disponible</p>
                                </div>
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :total="meta?.total ?? 0" :current-page="meta?.current_page ?? 1" :last-page="meta?.last_page ?? 1" :per-page="meta?.per_page ?? 10" @page-change="(page) => fetchConsumables(page)" @per-page-change="(perPage) => fetchConsumables(1, perPage)" />

        <Dialog v-model:open="deleteDialogOpen">
            <DialogContent class="max-w-sm">
                <DialogHeader>
                    <DialogTitle>Supprimer ce consommable ?</DialogTitle>
                    <DialogDescription>Vous êtes sur le point de supprimer {{ consumableToDelete?.name }}. Cette action est irréversible.</DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2 mt-2">
                    <Button variant="outline" class="flex-1" @click="deleteDialogOpen = false">Annuler</Button>
                    <Button variant="destructive" class="flex-1 gap-2" :disabled="deleting" @click="confirmDelete">
                        <Trash2 class="w-4 h-4" /> {{ deleting ? 'Suppression...' : 'Supprimer' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="statusDialogOpen">
            <DialogContent class="max-w-sm">
                <DialogHeader>
                    <DialogTitle>{{ consumableToToggle?.is_active ? 'Désactiver ce consommable ?' : 'Activer ce consommable ?' }}</DialogTitle>
                    <DialogDescription>Confirmez-vous cette modification de statut pour {{ consumableToToggle?.name }} ?</DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2 mt-2">
                    <Button variant="outline" class="flex-1" @click="statusDialogOpen = false">Annuler</Button>
                    <Button class="flex-1" :disabled="togglingStatus" @click="confirmToggleStatus">Confirmer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
