<script setup lang="ts">
import { onMounted, ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { AdminWrapper, AdminListToolbar, AdminServerPagination } from '../components'
import {
    Badge,
    Button,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components'
import { ImagingService } from '@/services'
import { useUnits } from '@/composables'
import { PermissionEnum, UnitType, type ImagingReportRecord, type PaginationMeta } from '@/types'
import { useAuthStore } from '@/stores'
import { toast } from 'vue-sonner'
import { CheckCircle2, Clock3, Edit3, Eye, FileText, Printer, Search } from 'lucide-vue-next'
import { printImagingReport } from '@/lib/imaging-report-print'

const router = useRouter()
const auth = useAuthStore()
const search = ref('')
const status = ref<'all' | 'pending' | 'validated'>('all')
const unitId = ref('all')
const { activeUnits, fetchActiveUnits } = useUnits()
const imagingUnits = computed(() => activeUnits.value.filter((unit) => [UnitType.MEDICO_TECHNIQUE, UnitType.CLINIC].includes(unit.type as UnitType)))
const reports = ref<ImagingReportRecord[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(false)
const stats = ref({ all: 0, pending: 0, validated: 0 })

async function fetchStats() {
    try {
        stats.value = await ImagingService.getStats({ search: search.value.trim() || undefined, unit_id: unitId.value === 'all' ? undefined : Number(unitId.value) })
    } catch {
        /* les compteurs restent inchangés en cas d'échec silencieux */
    }
}

async function fetchReports(page = 1, perPage = meta.value.per_page) {
    loading.value = true
    try {
        const response = await ImagingService.getReports({
            page,
            per_page: perPage,
            search: search.value.trim() || undefined,
            status: status.value !== 'all' ? status.value : undefined,
            unit_id: unitId.value === 'all' ? undefined : Number(unitId.value),
        })
        reports.value = response.data
        meta.value = response.meta
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de charger les comptes-rendus.')
    } finally {
        loading.value = false
    }
}

function submitSearch() {
    fetchReports(1)
    fetchStats()
}
function clearSearch() {
    search.value = ''
    fetchReports(1)
    fetchStats()
}
function filterByStatus(value: typeof status.value) {
    status.value = value
    fetchReports(1)
}
function filterByUnit(value: string) {
    unitId.value = value
    fetchReports(1)
    fetchStats()
}
function openReport(report: ImagingReportRecord) {
    router.push({
        name: 'admin.imaging.reports.view',
        params: { orderItemId: report.order_item_id },
    })
}
function editReport(report: ImagingReportRecord) {
    if (report.validated_at || !auth.can(PermissionEnum.CREATE_IMAGING)) return
    router.push({ name: 'admin.imaging.execute', params: { orderItemId: report.order_item_id } })
}
function interpreterName(report: ImagingReportRecord) {
    return (
        report.validator?.full_name ??
        (report.validated_at ? String(report.validated_by ?? '—') : null)
    )
}
function interpreterDate(report: ImagingReportRecord) {
    return report.validated_at ? new Date(report.validated_at).toLocaleString('fr-FR') : null
}
function printReport(report: ImagingReportRecord) {
    const printed = printImagingReport({
        patientName: report.order_item?.order?.visit?.patient?.full_name ?? 'Patient',
        visitId: report.order_item?.order?.visit?.id ?? '—',
        examinationName:
            report.order_item?.prestation_unit?.prestation?.name ?? 'Examen d’imagerie',
        report: report.report,
        validatedAt: report.validated_at,
        validatorName: report.validator?.full_name ?? null,
    })
    if (!printed) toast.error('Impossible d’imprimer le compte-rendu.')
}

onMounted(async () => {
    await fetchActiveUnits()
    fetchReports()
    fetchStats()
})
</script>

<template>
    <AdminWrapper title="Imagerie - Comptes-rendus">
        <template #actions>
            <AdminListToolbar
                v-model:search="search"
                placeholder="Patient, prestation, compte-rendu..."
                @search="submitSearch"
                @clear="clearSearch"
            ><Select :model-value="unitId" @update:model-value="(value) => filterByUnit(String(value))"><SelectTrigger class="w-48"><SelectValue placeholder="Toutes mes unités" /></SelectTrigger><SelectContent><SelectItem value="all">Toutes mes unités</SelectItem><SelectItem v-for="unit in imagingUnits" :key="unit.id" :value="String(unit.id)">{{ unit.name }}</SelectItem></SelectContent></Select><Select :model-value="status" @update:model-value="(value) => filterByStatus(value as typeof status)"><SelectTrigger class="w-44"><SelectValue placeholder="Statut" /></SelectTrigger><SelectContent><SelectItem value="all">Tous les statuts</SelectItem><SelectItem value="pending">À interpréter</SelectItem><SelectItem value="validated">Interprétés</SelectItem></SelectContent></Select></AdminListToolbar>
        </template>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
            <button
                type="button"
                class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50"
                :class="status === 'all' ? 'border-primary/60 bg-primary/5' : ''"
                @click="filterByStatus('all')"
            >
                <FileText class="w-4 h-4 text-slate-500 mb-2" />
                <p class="text-2xl font-bold">{{ stats.all }}</p>
                <p class="text-xs text-muted-foreground">Comptes-rendus</p>
            </button>
            <button
                type="button"
                class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50"
                :class="status === 'pending' ? 'border-primary/60 bg-primary/5' : ''"
                @click="filterByStatus('pending')"
            >
                <Clock3 class="w-4 h-4 text-amber-600 mb-2" />
                <p class="text-2xl font-bold text-amber-600">{{ stats.pending }}</p>
                <p class="text-xs text-muted-foreground">À valider</p>
            </button>
            <button
                type="button"
                class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50"
                :class="status === 'validated' ? 'border-primary/60 bg-primary/5' : ''"
                @click="filterByStatus('validated')"
            >
                <CheckCircle2 class="w-4 h-4 text-emerald-600 mb-2" />
                <p class="text-2xl font-bold text-emerald-600">{{ stats.validated }}</p>
                <p class="text-xs text-muted-foreground">Validés</p>
            </button>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20">
                        <TableHead>Patient</TableHead>
                        <TableHead>Examen</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Validé par</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="item in 6" :key="item" class="animate-pulse"
                            ><TableCell v-for="column in 5" :key="column"
                                ><div class="h-4 rounded bg-muted" /></TableCell
                        ></TableRow>
                    </template>
                    <template v-else>
                        <TableRow
                            v-for="report in reports"
                            :key="report.id"
                            class="hover:bg-muted/10 cursor-pointer"
                            @click="openReport(report)"
                        >
                            <TableCell>
                                <p class="font-medium">
                                    {{ report.order_item?.order?.visit?.patient?.full_name ?? '—' }}
                                </p>
                            </TableCell>
                            <TableCell>
                                <p class="text-sm">
                                    {{
                                        report.order_item?.prestation_unit?.prestation?.name ?? '—'
                                    }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ report.order_item?.order?.unit?.name ?? '—' }}
                                </p>
                            </TableCell>
                            <TableCell
                                ><Badge :variant="report.validated_at ? 'default' : 'outline'">{{
                                    report.validated_at ? 'Validé' : 'À valider'
                                }}</Badge></TableCell
                            >
                            <TableCell class="text-sm text-muted-foreground"
                                ><template v-if="report.validated_at"
                                    ><p>{{ interpreterName(report) }}</p>
                                    <p class="text-xs">{{ interpreterDate(report) }}</p></template
                                ><span v-else>Non interprété</span></TableCell
                            >
                            <TableCell
                                ><div class="flex items-center gap-1">
                                    <Button
                                        v-if="!report.validated_at"
                                        variant="ghost"
                                        size="icon"
                                        title="Modifier le compte-rendu"
                                        @click.stop="editReport(report)"
                                        ><Edit3 class="w-4 h-4" /></Button
                                    ><Button
                                        variant="ghost"
                                        size="icon"
                                        title="Voir le compte-rendu"
                                        @click.stop="openReport(report)"
                                        ><Eye class="w-4 h-4" /></Button
                                    ><Button
                                        variant="ghost"
                                        size="icon"
                                        title="Imprimer le compte-rendu"
                                        @click.stop="printReport(report)"
                                        ><Printer class="w-4 h-4"
                                    /></Button></div
                            ></TableCell>
                        </TableRow>
                        <TableRow v-if="!reports.length"
                            ><TableCell colspan="5" class="py-8 text-center text-muted-foreground"
                                ><Search class="mx-auto mb-2 w-5 h-5 opacity-40" />Aucun
                                compte-rendu trouvé.</TableCell
                            ></TableRow
                        >
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination
            :total="meta.total"
            :current-page="meta.current_page"
            :last-page="meta.last_page"
            :per-page="meta.per_page"
            @page-change="(page) => fetchReports(page)"
            @per-page-change="(perPage) => fetchReports(1, perPage)"
        />
    </AdminWrapper>
</template>
