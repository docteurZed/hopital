<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { AdminWrapper, AdminListToolbar, AdminServerPagination, NewEncounterDialog } from '../components'
import { Badge, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow, Button } from '@/components'
import { CareService } from '@/services'
import type { CareExecutionRecord, PaginationMeta } from '@/types'
import { toast } from 'vue-sonner'
import { Activity, Ban, CheckCircle2, Eye, HeartPulse, Search, TriangleAlert } from 'lucide-vue-next'

const router = useRouter()
const search = ref('')
const status = ref<'all' | 'planned' | 'started' | 'completed' | 'cancelled'>('all')
const cares = ref<CareExecutionRecord[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(false)
const stats = ref({ all: 0, planned: 0, started: 0, completed: 0, cancelled: 0 })

const STATUS_LABELS: Record<string, string> = { planned: 'Planifié', started: 'En cours', completed: 'Terminé', cancelled: 'Annulé' }
const STATUS_VARIANTS: Record<string, 'default' | 'outline' | 'destructive'> = { planned: 'outline', started: 'outline', completed: 'default', cancelled: 'destructive' }

async function fetchStats() {
    try { stats.value = await CareService.getStats({ search: search.value.trim() || undefined }) }
    catch { /* les compteurs restent inchangés en cas d'échec silencieux */ }
}

async function fetchCareExecutions(page = 1, perPage = meta.value.per_page) {
    loading.value = true
    try {
        const response = await CareService.getAll({
            page,
            per_page: perPage,
            search: search.value.trim() || undefined,
            status: status.value !== 'all' ? status.value : undefined,
        })
        cares.value = response.data
        meta.value = response.meta
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de charger les soins.')
    } finally {
        loading.value = false
    }
}

function submitSearch() { fetchCareExecutions(1); fetchStats() }
function clearSearch() { search.value = ''; fetchCareExecutions(1); fetchStats() }
function filterByStatus(value: typeof status.value) { status.value = value; fetchCareExecutions(1) }
function openCare(care: CareExecutionRecord) { router.push({ name: 'admin.care.execute', params: { orderItemId: care.order_item_id } }) }
function onQuickCreated(payload: { orderItemId: number }) { router.push({ name: 'admin.care.execute', params: { orderItemId: payload.orderItemId } }) }

onMounted(() => { fetchCareExecutions(); fetchStats() })
</script>

<template>
    <AdminWrapper title="Soins exécutés">
        <template #actions>
            <NewEncounterDialog module-type="care" trigger-label="Nouveau soin" @created="onQuickCreated" />
            <AdminListToolbar v-model:search="search" placeholder="Patient, prestation, détails..." @search="submitSearch" @clear="clearSearch" />
        </template>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
            <button type="button" class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50" :class="status === 'all' ? 'border-primary/60 bg-primary/5' : ''" @click="filterByStatus('all')">
                <HeartPulse class="w-4 h-4 text-slate-500 mb-2" /><p class="text-2xl font-bold">{{ stats.all }}</p><p class="text-xs text-muted-foreground">Tous les soins</p>
            </button>
            <button type="button" class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50" :class="status === 'started' ? 'border-primary/60 bg-primary/5' : ''" @click="filterByStatus('started')">
                <Activity class="w-4 h-4 text-amber-600 mb-2" /><p class="text-2xl font-bold text-amber-600">{{ stats.started }}</p><p class="text-xs text-muted-foreground">En cours</p>
            </button>
            <button type="button" class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50" :class="status === 'completed' ? 'border-primary/60 bg-primary/5' : ''" @click="filterByStatus('completed')">
                <CheckCircle2 class="w-4 h-4 text-emerald-600 mb-2" /><p class="text-2xl font-bold text-emerald-600">{{ stats.completed }}</p><p class="text-xs text-muted-foreground">Terminés</p>
            </button>
            <button type="button" class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50" :class="status === 'cancelled' ? 'border-primary/60 bg-primary/5' : ''" @click="filterByStatus('cancelled')">
                <Ban class="w-4 h-4 text-destructive mb-2" /><p class="text-2xl font-bold text-destructive">{{ stats.cancelled }}</p><p class="text-xs text-muted-foreground">Annulés</p>
            </button>
        </div>

        <div class="flex justify-end mb-4">
            <Select :model-value="status" @update:model-value="(value) => filterByStatus(value as typeof status)">
                <SelectTrigger class="w-48"><SelectValue placeholder="Filtrer par statut" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Tous les statuts</SelectItem>
                    <SelectItem value="planned">Planifié</SelectItem>
                    <SelectItem value="started">En cours</SelectItem>
                    <SelectItem value="completed">Terminé</SelectItem>
                    <SelectItem value="cancelled">Annulé</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20">
                        <TableHead>Patient</TableHead>
                        <TableHead>Soin</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Incident</TableHead>
                        <TableHead>Responsable</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="item in 6" :key="item" class="animate-pulse"><TableCell v-for="column in 6" :key="column"><div class="h-4 rounded bg-muted" /></TableCell></TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="care in cares" :key="care.id" class="hover:bg-muted/10 cursor-pointer" @click="openCare(care)">
                            <TableCell>
                                <p class="font-medium">{{ care.order_item?.order?.visit?.patient?.full_name ?? '—' }}</p>
                                <code class="text-xs text-muted-foreground">Admission #{{ care.order_item?.order?.visit?.id ?? '—' }}</code>
                            </TableCell>
                            <TableCell>
                                <p class="text-sm">{{ care.order_item?.prestation_unit?.prestation?.name ?? '—' }}</p>
                                <p class="text-xs text-muted-foreground">{{ care.order_item?.order?.unit?.name ?? '—' }}</p>
                            </TableCell>
                            <TableCell><Badge :variant="STATUS_VARIANTS[care.status]">{{ STATUS_LABELS[care.status] }}</Badge></TableCell>
                            <TableCell><Badge v-if="care.has_incident" variant="destructive" class="gap-1"><TriangleAlert class="w-3 h-3" /> Incident</Badge><span v-else class="text-muted-foreground">—</span></TableCell>
                            <TableCell>{{ care.provider?.full_name ?? '—' }}</TableCell>
                            <TableCell><Button variant="ghost" size="icon" title="Voir le soin" @click.stop="openCare(care)"><Eye class="w-4 h-4" /></Button></TableCell>
                        </TableRow>
                        <TableRow v-if="!cares.length"><TableCell colspan="6" class="py-8 text-center text-muted-foreground"><Search class="mx-auto mb-2 w-5 h-5 opacity-40" />Aucun soin trouvé.</TableCell></TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page" :per-page="meta.per_page" @page-change="(page) => fetchCareExecutions(page)" @per-page-change="(perPage) => fetchCareExecutions(1, perPage)" />
    </AdminWrapper>
</template>


