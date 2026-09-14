<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Badge, Button, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { LaboratoryService } from '@/services'
import { useUnits } from '@/composables'
import { PermissionEnum, UnitType, type LaboratoryResultRecord, type PaginationMeta } from '@/types'
import { useAuthStore } from '@/stores'
import { CheckCircle, Clock3, Edit3, Eye, FlaskConical, Printer, Search } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import { formatDate } from '@/lib/utils'
import { printLaboratoryResult } from '@/lib/laboratory-result-print'

const router = useRouter()
const auth = useAuthStore()
const search = ref('')
const status = ref<'all' | 'pending' | 'validated'>('all')
const unitId = ref('all')
const { activeUnits, fetchActiveUnits } = useUnits()
const medicoTechnicalUnits = computed(() => activeUnits.value.filter((unit) => unit.type === UnitType.MEDICO_TECHNIQUE))
const results = ref<LaboratoryResultRecord[]>([])
const loading = ref(false)
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const pendingCount = computed(() => results.value.filter((result) => !result.validated_at).length)
const validatedCount = computed(() => results.value.filter((result) => result.validated_at).length)

async function fetchResults(page = 1, perPage = meta.value.per_page) {
    loading.value = true
    try {
        const response = await LaboratoryService.getResults({ page, per_page: perPage, search: search.value.trim() || undefined, status: status.value !== 'all' ? status.value : undefined, unit_id: unitId.value === 'all' ? undefined : Number(unitId.value) })
        results.value = response.data
        meta.value = response.meta
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de charger les résultats.') }
    finally { loading.value = false }
}
function openResult(result: LaboratoryResultRecord) { router.push({ name: 'admin.laboratory.results.view', params: { orderItemId: result.order_item_id } }) }
function editResult(result: LaboratoryResultRecord) {
    if (result.validated_at || !auth.can(PermissionEnum.CREATE_LABORATORY)) return
    router.push({ name: 'admin.laboratory.execute', params: { orderItemId: result.order_item_id } })
}
function patientName(result: LaboratoryResultRecord) { return result.order_item?.order?.visit?.patient?.full_name ?? 'Patient non renseigné' }
function examName(result: LaboratoryResultRecord) { return result.order_item?.prestation_unit?.prestation?.name ?? `Analyse #${result.order_item_id}` }
function interpreterName(result: LaboratoryResultRecord) { return result.validator?.full_name ?? (result.validated_at ? String(result.validated_by ?? '—') : null) }
function interpreterDate(result: LaboratoryResultRecord) { return result.validated_at ? formatDate(result.validated_at, true) : null }
function printResult(result: LaboratoryResultRecord) {
    const printed = printLaboratoryResult({
        patientName: patientName(result),
        visitId: result.order_item?.order?.visit?.id ?? '—',
        examinationName: examName(result),
        items: result.items ?? [],
        conclusion: result.conclusion ?? '',
    })
    if (!printed) toast.error('Impossible d’imprimer le résultat.')
}
function clearSearch() { search.value = ''; fetchResults() }
function filterByStatus(value: typeof status.value) { status.value = value; fetchResults(1) }
function filterByUnit(value: string) { unitId.value = value; fetchResults(1) }
onMounted(async () => { await fetchActiveUnits(); await fetchResults() })
</script>

<template>
    <AdminWrapper title="Laboratoire - Résultats">
        <template #actions><AdminListToolbar :search="search" placeholder="Patient, analyse..." @update:search="(value) => search = value" @search="() => fetchResults(1)" @clear="clearSearch"><Select :model-value="unitId" @update:model-value="(value) => filterByUnit(String(value))"><SelectTrigger class="w-48"><SelectValue placeholder="Toutes mes unités" /></SelectTrigger><SelectContent><SelectItem value="all">Toutes mes unités</SelectItem><SelectItem v-for="unit in medicoTechnicalUnits" :key="unit.id" :value="String(unit.id)">{{ unit.name }}</SelectItem></SelectContent></Select><Select :model-value="status" @update:model-value="(value) => filterByStatus(value as typeof status)"><SelectTrigger class="w-44"><SelectValue placeholder="Statut" /></SelectTrigger><SelectContent><SelectItem value="all">Tous les statuts</SelectItem><SelectItem value="pending">À interpréter</SelectItem><SelectItem value="validated">Interprétés</SelectItem></SelectContent></Select></AdminListToolbar></template>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6"><div class="rounded-2xl border bg-card p-4"><FlaskConical class="w-4 h-4 text-slate-500 mb-2"/><p class="text-2xl font-bold">{{ meta.total }}</p><p class="text-xs text-muted-foreground">Résultats</p></div><div class="rounded-2xl border bg-card p-4"><Clock3 class="w-4 h-4 text-amber-600 mb-2"/><p class="text-2xl font-bold text-amber-600">{{ pendingCount }}</p><p class="text-xs text-muted-foreground">À valider</p></div><div class="rounded-2xl border bg-card p-4"><CheckCircle class="w-4 h-4 text-emerald-600 mb-2"/><p class="text-2xl font-bold text-emerald-600">{{ validatedCount }}</p><p class="text-xs text-muted-foreground">Validés</p></div></div>
        <div class="rounded-2xl border overflow-hidden shadow-sm"><Table><TableHeader><TableRow class="bg-muted/20"><TableHead>Patient</TableHead><TableHead>Analyse</TableHead><TableHead>Interprétation</TableHead><TableHead>Statut</TableHead><TableHead>Actions</TableHead></TableRow></TableHeader><TableBody><template v-if="loading"><TableRow v-for="item in 6" :key="item" class="animate-pulse"><TableCell v-for="column in 5" :key="column"><div class="h-4 rounded bg-muted"/></TableCell></TableRow></template><template v-else><TableRow v-for="result in results" :key="result.id" class="hover:bg-muted/10"><TableCell><p class="font-medium">{{ patientName(result) }}</p></TableCell><TableCell><p class="font-medium">{{ examName(result) }}</p></TableCell><TableCell class="text-sm text-muted-foreground"><template v-if="result.validated_at"><p>{{ interpreterName(result) }}</p><p class="text-xs">{{ interpreterDate(result) }}</p></template><span v-else>Non interprété</span></TableCell><TableCell><Badge :variant="result.validated_at ? 'default' : 'outline'">{{ result.validated_at ? 'Interprété' : 'À interpréter' }}</Badge></TableCell><TableCell><div class="flex items-center gap-1"><Button v-if="!result.validated_at" variant="ghost" size="icon" title="Modifier le résultat" @click="editResult(result)"><Edit3 class="w-4 h-4"/></Button><Button variant="ghost" size="icon" title="Voir le résultat" @click="openResult(result)"><Eye class="w-4 h-4"/></Button><Button variant="ghost" size="icon" title="Imprimer le résultat" @click="printResult(result)"><Printer class="w-4 h-4"/></Button></div></TableCell></TableRow><TableRow v-if="!results.length"><TableCell colspan="5" class="py-8 text-center text-muted-foreground"><Search class="mx-auto mb-2 w-5 h-5 opacity-40"/>Aucun résultat.</TableCell></TableRow></template></TableBody></Table></div>
        <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page" :per-page="meta.per_page" @page-change="(page) => fetchResults(page)" @per-page-change="(perPage) => fetchResults(1, perPage)"/>
    </AdminWrapper>
</template>
