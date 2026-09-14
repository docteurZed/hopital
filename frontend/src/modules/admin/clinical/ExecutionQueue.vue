<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, Field, Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper, NewEncounterDialog } from '../components'
import { useUnits } from '@/composables'
import { CareService, ClinicalQueueService, ConsultationService, ImagingService, LaboratoryService, type ClinicalModule } from '@/services'
import { useAuthStore } from '@/stores'
import { UnitType, type OrderItem, type PaginationMeta } from '@/types'
import { PermissionEnum } from '@/types'
import { toast } from 'vue-sonner'
import { Activity, ClipboardList, Clock3, Eye, FlaskConical, Play, Search, UserRound } from 'lucide-vue-next'

const props = defineProps<{
    module: ClinicalModule
    title: string
    destinationRoute: string
    todayOnly?: boolean
    usesOrderItemParam?: boolean
    source?: 'clinical' | 'laboratory-analysis'
}>()

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const creationPermission = computed(() => ({
    consultation: PermissionEnum.CREATE_CONSULTATIONS,
    laboratory: PermissionEnum.CREATE_LABORATORY,
    imaging: PermissionEnum.CREATE_IMAGING,
    care: PermissionEnum.CREATE_CARE,
    hospitalization: PermissionEnum.MANAGE_HOSPITALIZATIONS,
}[props.module]))
const { activeUnits, fetchActiveUnits } = useUnits()
const unitId = ref('all')
const search = ref('')
const entries = ref<OrderItem[]>([])
const loading = ref(false)
const claimingId = ref<number | null>(null)
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const patientPage = ref(1)
const patientsPerPage = ref(10)
const isAdministrator = computed(() => ['super_administrateur', 'administrateur'].includes(auth.user?.role))
const availableUnits = computed(() => {
    const technicalUnits = activeUnits.value.filter((unit) =>
        props.module === 'laboratory' || props.module === 'imaging'
            ? props.module === 'imaging'
                ? [UnitType.MEDICO_TECHNIQUE, UnitType.CLINIC].includes(unit.type as UnitType)
                : unit.type === UnitType.MEDICO_TECHNIQUE
            : true,
    )
    if (isAdministrator.value) return technicalUnits

    const userUnitIds = new Set((auth.user?.units ?? []).map((unit: { id: number }) => unit.id))
    return technicalUnits.filter((unit) => userUnitIds.has(unit.id))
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
const groupedLaboratoryEntries = computed(() => {
    const groups = new Map<number, { visitId: number; patientName: string; priority: string; items: OrderItem[] }>()

    visibleEntries.value.forEach((entry) => {
        const visitId = entry.order?.visit?.id ?? entry.id
        const group = groups.get(visitId)
        if (group) {
            group.items.push(entry)
            if (entry.order?.priority === 'urgent') group.priority = 'urgent'
            return
        }

        groups.set(visitId, {
            visitId,
            patientName: entry.order?.visit?.patient?.full_name ?? 'Patient non renseigné',
            priority: entry.order?.priority ?? 'routine',
            items: [entry],
        })
    })

    return Array.from(groups.values())
})
const paginatedLaboratoryEntries = computed(() => {
    const start = (patientPage.value - 1) * patientsPerPage.value
    return groupedLaboratoryEntries.value.slice(start, start + patientsPerPage.value)
})
const laboratoryPatientsLastPage = computed(() => Math.max(1, Math.ceil(groupedLaboratoryEntries.value.length / patientsPerPage.value)))
const groupedAnalysisEntries = computed(() => {
    const groups = new Map<string, { specimenReference: string; specimenStatus: string; container: string | null; visitId: number; patientName: string; items: OrderItem[] }>()

    visibleEntries.value.forEach((entry) => {
        const specimen = entry.laboratory_specimens?.[0]
        const visitId = entry.order?.visit?.id ?? entry.id
        const groupKey = `${visitId}:${specimen?.id ?? entry.id}`
        const group = groups.get(groupKey)
        if (group) {
            group.items.push(entry)
            return
        }

        groups.set(groupKey, {
            specimenReference: specimen?.reference ?? `Échantillon #${entry.id}`,
            specimenStatus: specimen?.status ?? 'collected',
            container: specimen?.container ?? null,
            visitId,
            patientName: entry.order?.visit?.patient?.full_name ?? 'Patient non renseigné',
            items: [entry],
        })
    })

    return Array.from(groups.values())
})

function laboratoryGroupEntry(group: { items: OrderItem[] }) {
    return group.items.find((item) => item.workflow_status === 'ready') ?? group.items[0] ?? null
}

function openLaboratoryGroup(group: { items: OrderItem[] }) {
    const entry = laboratoryGroupEntry(group)
    if (entry) openEntry(entry)
}

async function fetchQueue(page = 1, perPage = meta.value.per_page) {
    loading.value = true
    try {
        const params = {
            page,
            per_page: props.module === 'laboratory' && !props.source ? 100 : perPage,
            unit_id: unitId.value === 'all' ? undefined : Number(unitId.value),
            today: props.todayOnly ? 1 : undefined,
        }
        const response = props.source === 'laboratory-analysis'
            ? await LaboratoryService.getPendingResults(params)
            : await ClinicalQueueService.getQueue(props.module, params)
        entries.value = response.data
        meta.value = response.meta
        if (props.module === 'laboratory' && !props.source) patientPage.value = 1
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
    patientPage.value = 1
}

const quickCreateModule = computed(() => (props.module === 'hospitalization' ? null : props.module))

function onQuickCreated(payload: { orderItemId: number }) {
    fetchQueue(meta.value.current_page)
    // Une analyse tout juste créée n'a pas encore de prélèvement : toujours passer par le
    // prélèvement d'abord, même depuis la file "Analyses à réaliser" (déjà prélevées).
    if (props.module === 'laboratory') {
        router.push({ name: 'admin.laboratory.collection', params: { orderItemId: payload.orderItemId }, query: { refresh: String(Date.now()) } })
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
watch(search, () => { if (props.module === 'laboratory' && !props.source) patientPage.value = 1 })
watch(() => route.query.refresh, () => fetchQueue(1))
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
            <AdminListToolbar
                :search="search"
                placeholder="Patient, prestation, unité..."
                actions-class="ml-0"
                @update:search="(value) => (search = value)"
                @clear="clearSearch"
            >
                <NewEncounterDialog
                    v-if="quickCreateModule && auth.can(creationPermission)"
                    :module-type="quickCreateModule"
                    :trigger-label="props.module === 'consultation' ? 'Nouvelle consultation' : 'Nouveau'"
                    @created="onQuickCreated"
                />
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
        <div v-else-if="props.module === 'laboratory' && props.source !== 'laboratory-analysis' && groupedLaboratoryEntries.length" class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4">
            <article v-for="group in paginatedLaboratoryEntries" :key="group.visitId" class="rounded-2xl border bg-card p-5 space-y-4 transition-colors hover:border-primary/40">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0"><div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0"><UserRound class="w-5 h-5" /></div><div class="min-w-0"><p class="font-semibold truncate">{{ group.patientName }}</p><p class="text-xs text-muted-foreground">Admission #{{ group.visitId }}</p></div></div>
                    <Badge :class="group.priority === 'urgent' ? 'bg-red-100 text-red-700 hover:bg-red-100' : ''" variant="outline">{{ group.priority === 'urgent' ? 'Urgent' : 'Routine' }}</Badge>
                </div>
                <div class="border-y py-3 space-y-2"><p class="text-xs font-medium text-muted-foreground">{{ group.items.length }} analyse(s) à prélever</p><div v-for="item in group.items" :key="item.id" class="flex items-center justify-between gap-2"><span class="text-sm truncate">{{ item.prestation_unit?.prestation?.name ?? 'Analyse' }}</span><span class="inline-flex rounded-full px-2 py-1 text-xs font-medium shrink-0" :class="item.workflow_status === 'in_progress' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">{{ item.workflow_status === 'in_progress' ? 'En cours' : 'En attente' }}</span></div></div>
                <div class="flex items-center justify-between gap-3"><span class="text-xs text-muted-foreground">Un prélèvement peut regrouper ces analyses</span><Button size="sm" class="gap-2" :disabled="claimingId === laboratoryGroupEntry(group)?.id" @click="openLaboratoryGroup(group)"><Play class="w-4 h-4" /> Prélever</Button></div>
            </article>
        </div>
        <div v-else-if="false" class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4">
            <article v-for="group in groupedAnalysisEntries" :key="`${group.visitId}-${group.specimenReference}`" class="rounded-2xl border bg-card p-5 space-y-4 transition-colors hover:border-primary/40">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-3 min-w-0"><div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0"><FlaskConical class="w-5 h-5" /></div><div class="min-w-0"><p class="font-semibold truncate">{{ group.patientName }}</p><p class="text-xs text-muted-foreground">Admission #{{ group.visitId }}</p></div></div><Badge variant="secondary" class="font-mono shrink-0">{{ group.specimenReference }}</Badge></div>
                <div class="border-y py-3 space-y-2"><div class="flex items-center justify-between gap-2"><p class="text-xs font-medium text-muted-foreground">{{ group.items.length }} examen(s) sur ce prélèvement</p><span v-if="group.container" class="text-xs text-muted-foreground">{{ group.container }}</span></div><div v-for="item in group.items" :key="item.id" class="flex items-center justify-between gap-3 rounded-lg bg-muted/40 px-3 py-2"><span class="text-sm font-medium truncate">{{ item.prestation_unit?.prestation?.name ?? 'Analyse laboratoire' }}</span><Button size="sm" class="gap-2 shrink-0" :disabled="claimingId === item.id" @click="openEntry(item)"><Play class="w-4 h-4" /> Saisir résultats</Button></div></div>
                <p class="text-xs text-muted-foreground">Référence à utiliser pour retrouver le tube.</p>
            </article>
        </div>
        <div v-else-if="visibleEntries.length" class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4">
            <article v-for="entry in visibleEntries" :key="entry.id" class="rounded-2xl border bg-card p-5 space-y-4 transition-colors hover:border-primary/40">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-3 min-w-0"><div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0"><UserRound class="w-5 h-5" /></div><div class="min-w-0"><p class="font-semibold truncate">{{ entry.order?.visit?.patient?.full_name ?? 'Patient non renseigné' }}</p><p class="text-xs text-muted-foreground">Admission #{{ entry.order?.visit?.id ?? '—' }}</p></div></div><Badge :class="entry.order?.priority === 'urgent' ? 'bg-red-100 text-red-700 hover:bg-red-100' : ''" variant="outline">{{ entry.order?.priority === 'urgent' ? 'Urgent' : 'Routine' }}</Badge></div>
                <div class="border-y py-3 space-y-1"><p class="text-sm font-medium">{{ entry.prestation_unit?.prestation?.name ?? 'Prestation' }}</p><p class="text-xs text-muted-foreground">{{ entry.order?.unit?.name ?? entry.prestation_unit?.unit?.name ?? 'Unité non renseignée' }}</p><p v-if="props.source === 'laboratory-analysis' && entry.laboratory_specimens?.[0]?.reference" class="text-xs font-mono text-primary">Tube : {{ entry.laboratory_specimens[0].reference }}</p></div>
                <div class="flex items-center justify-between gap-3"><span class="inline-flex rounded-full px-2 py-1 text-xs font-medium" :class="entry.workflow_status === 'in_progress' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">{{ entry.workflow_status === 'in_progress' ? 'En cours' : 'En attente' }}</span><Button size="sm" class="gap-2" :disabled="claimingId === entry.id" @click="openEntry(entry)"><Play v-if="entry.workflow_status === 'ready'" class="w-4 h-4" /><Eye v-else class="w-4 h-4" />{{ entryActionLabel(entry) }}</Button></div>
            </article>
        </div>
        <div v-else class="rounded-2xl border border-dashed py-12 text-center text-muted-foreground"><div class="flex flex-col items-center gap-2"><div class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center"><Search class="w-6 h-6 opacity-30" /></div><p>Aucun dossier en attente.</p></div></div>

        <AdminServerPagination
            :total="props.module === 'laboratory' && !props.source ? groupedLaboratoryEntries.length : meta.total"
            :current-page="props.module === 'laboratory' && !props.source ? patientPage : meta.current_page"
            :last-page="props.module === 'laboratory' && !props.source ? laboratoryPatientsLastPage : meta.last_page"
            :per-page="props.module === 'laboratory' && !props.source ? patientsPerPage : meta.per_page"
            @page-change="(page) => props.module === 'laboratory' && !props.source ? patientPage = page : fetchQueue(page)"
            @per-page-change="(perPage) => props.module === 'laboratory' && !props.source ? (patientsPerPage = perPage, patientPage = 1) : fetchQueue(1, perPage)"
        />
    </AdminWrapper>
</template>