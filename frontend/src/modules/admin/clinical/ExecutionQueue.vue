<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { Badge, Button, Field, Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper, NewEncounterDialog } from '../components'
import { useUnits } from '@/composables'
import { CareService, ClinicalQueueService, ConsultationService, ImagingService, LaboratoryService, type ClinicalModule } from '@/services'
import { useAuthStore } from '@/stores'
import type { OrderItem, PaginationMeta } from '@/types'
import { toast } from 'vue-sonner'
import { Activity, ClipboardList, Clock3, Eye, Play, Search, UserRound } from 'lucide-vue-next'

const props = defineProps<{
    module: ClinicalModule
    title: string
    destinationRoute: string
    todayOnly?: boolean
    usesOrderItemParam?: boolean
    source?: 'clinical' | 'laboratory-analysis'
}>()

const router = useRouter()
const auth = useAuthStore()
const { activeUnits, fetchActiveUnits } = useUnits()
const unitId = ref('all')
const search = ref('')
const entries = ref<OrderItem[]>([])
const loading = ref(false)
const claimingId = ref<number | null>(null)
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const isAdministrator = computed(() => ['super_administrateur', 'administrateur'].includes(auth.user?.role))
const availableUnits = computed(() => {
    if (isAdministrator.value) return activeUnits.value

    const userUnitIds = new Set((auth.user?.units ?? []).map((unit: { id: number }) => unit.id))
    return activeUnits.value.filter((unit) => userUnitIds.has(unit.id))
})
const visibleEntries = computed(() => {
    const query = search.value.trim().toLocaleLowerCase('fr-FR')
    if (!query) return entries.value

    return entries.value.filter((entry) => [
        entry.order?.visit?.patient?.full_name,
        entry.prestation_unit?.prestation?.name,
        entry.order?.unit?.name,
    ].some((value) => value?.toLocaleLowerCase('fr-FR').includes(query)))
})
const waitingCount = computed(() => entries.value.filter((entry) => entry.workflow_status === 'ready').length)
const inProgressCount = computed(() => entries.value.filter((entry) => entry.workflow_status === 'in_progress').length)

async function fetchQueue(page = 1, perPage = meta.value.per_page) {
    loading.value = true
    try {
        const params = {
            page,
            per_page: perPage,
            unit_id: unitId.value === 'all' ? undefined : Number(unitId.value),
            today: props.todayOnly ? 1 : undefined,
        }
        const response = props.source === 'laboratory-analysis'
            ? await LaboratoryService.getPendingResults(params)
            : await ClinicalQueueService.getQueue(props.module, params)
        entries.value = response.data
        meta.value = response.meta
    } catch {
        toast.error('Impossible de charger la liste d’attente.')
    } finally {
        loading.value = false
    }
}

async function openEntry(entry: OrderItem) {
    claimingId.value = entry.id
    try {
        if (entry.workflow_status === 'ready' && props.module === 'consultation') {
            await ConsultationService.start(entry.id)
        }
        if (entry.workflow_status === 'ready' && props.module === 'care') {
            await CareService.start(entry.id)
        }
        if (entry.workflow_status === 'ready' && props.module === 'imaging') {
            await ImagingService.start(entry.id)
        }

        router.push(props.usesOrderItemParam
            ? { name: props.destinationRoute, params: { orderItemId: entry.id } }
            : { name: props.destinationRoute, query: { order_item_id: entry.id } })
    } catch {
        toast.error('Impossible de prendre ce dossier en charge.')
    } finally {
        claimingId.value = null
    }
}

function clearSearch() {
    search.value = ''
}

const quickCreateModule = computed(() => (props.module === 'hospitalization' ? null : props.module))

function onQuickCreated(payload: { orderItemId: number }) {
    fetchQueue(meta.value.current_page)
    // Une analyse tout juste créée n'a pas encore de prélèvement : toujours passer par le
    // prélèvement d'abord, même depuis la file "Analyses à réaliser" (déjà prélevées).
    if (props.module === 'laboratory') {
        router.push({ name: 'admin.laboratory.collection', params: { orderItemId: payload.orderItemId } })
        return
    }
    router.push(props.usesOrderItemParam
        ? { name: props.destinationRoute, params: { orderItemId: payload.orderItemId } }
        : { name: props.destinationRoute, query: { order_item_id: payload.orderItemId } })
}

function entryActionLabel(entry: OrderItem) {
    if (props.source === 'laboratory-analysis') return 'Saisir résultats'
    if (entry.workflow_status !== 'ready') return 'Ouvrir'
    if (props.module === 'laboratory') return 'Prélever'
    if (props.module === 'imaging') return 'Réaliser l’examen'
    return 'Prendre en charge'
}

watch(unitId, () => fetchQueue(1))
watch(
    () => props.module,
    () => fetchQueue(1),
)
onMounted(async () => {
    await fetchActiveUnits()
    await fetchQueue()
})
</script>

<template>
    <AdminWrapper :title="title">
        <template #actions>
            <NewEncounterDialog v-if="quickCreateModule" :module-type="quickCreateModule" trigger-label="Nouveau" @created="onQuickCreated" />
            <AdminListToolbar
                :search="search"
                placeholder="Patient, prestation, unité..."
                @update:search="(value) => (search = value)"
                @clear="clearSearch"
            >
                <Field class="w-full sm:w-64">
                    <Select v-model="unitId">
                        <SelectTrigger><SelectValue placeholder="Toutes mes unités" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Toutes mes unités</SelectItem>
                            <SelectItem v-for="unit in availableUnits" :key="unit.id" :value="String(unit.id)">
                                {{ unit.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </Field>
            </AdminListToolbar>
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <ClipboardList class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ meta.total }}</p>
                <p class="text-xs text-muted-foreground">Total en file</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950 flex items-center justify-center mb-1">
                    <Clock3 class="w-4 h-4 text-amber-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-amber-600">{{ waitingCount }}</p>
                <p class="text-xs text-muted-foreground">En attente</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
                    <Activity class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-emerald-600">{{ inProgressCount }}</p>
                <p class="text-xs text-muted-foreground">En cours</p>
            </div>
        </div>

        <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4">
            <div v-for="item in 6" :key="item" class="h-44 rounded-2xl border bg-card animate-pulse" />
        </div>
        <div v-else-if="visibleEntries.length" class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4">
            <article v-for="entry in visibleEntries" :key="entry.id" class="rounded-2xl border bg-card p-5 space-y-4 transition-colors hover:border-primary/40">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0"><div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0"><UserRound class="w-5 h-5" /></div><div class="min-w-0"><p class="font-semibold truncate">{{ entry.order?.visit?.patient?.full_name ?? 'Patient non renseigné' }}</p><p class="text-xs text-muted-foreground">Admission #{{ entry.order?.visit?.id ?? '—' }}</p></div></div>
                    <Badge :class="entry.order?.priority === 'urgent' ? 'bg-red-100 text-red-700 hover:bg-red-100' : ''" variant="outline">{{ entry.order?.priority === 'urgent' ? 'Urgent' : 'Routine' }}</Badge>
                </div>
                <div class="border-y py-3 space-y-1"><p class="text-sm font-medium">{{ entry.prestation_unit?.prestation?.name ?? 'Prestation' }}</p><p class="text-xs text-muted-foreground">{{ entry.order?.unit?.name ?? entry.prestation_unit?.unit?.name ?? 'Unité non renseignée' }}</p></div>
                <div class="flex items-center justify-between gap-3"><span class="inline-flex rounded-full px-2 py-1 text-xs font-medium" :class="entry.workflow_status === 'in_progress' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">{{ entry.workflow_status === 'in_progress' ? 'En cours' : 'En attente' }}</span><Button size="sm" class="gap-2" :disabled="claimingId === entry.id" @click="openEntry(entry)"><Play v-if="entry.workflow_status === 'ready'" class="w-4 h-4" /><Eye v-else class="w-4 h-4" />{{ entryActionLabel(entry) }}</Button></div>
            </article>
        </div>
        <div v-else class="rounded-2xl border border-dashed py-12 text-center text-muted-foreground"><div class="flex flex-col items-center gap-2"><div class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center"><Search class="w-6 h-6 opacity-30" /></div><p>Aucun dossier en attente.</p></div></div>

        <AdminServerPagination
            :total="meta.total"
            :current-page="meta.current_page"
            :last-page="meta.last_page"
            :per-page="meta.per_page"
            @page-change="(page) => fetchQueue(page)"
            @per-page-change="(perPage) => fetchQueue(1, perPage)"
        />
    </AdminWrapper>
</template>