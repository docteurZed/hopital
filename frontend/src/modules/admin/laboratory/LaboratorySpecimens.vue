<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import {
    Badge,
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Field,
    FieldLabel,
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
    Textarea,
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { LaboratoryService } from '@/services'
import { useUnits } from '@/composables'
import { PermissionEnum, UnitType, type LaboratorySpecimenRecord, type PaginationMeta } from '@/types'
import { useAuthStore } from '@/stores'
import { CheckCircle, Clock3, Droplets, Eye, Search } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const search = ref('')
const auth = useAuthStore()
const unitId = ref('all')
const { activeUnits, fetchActiveUnits } = useUnits()
const medicoTechnicalUnits = computed(() =>
    activeUnits.value.filter((unit) => unit.type === UnitType.MEDICO_TECHNIQUE),
)
const specimens = ref<LaboratorySpecimenRecord[]>([])
const loading = ref(false)
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const selected = ref<LaboratorySpecimenRecord | null>(null)
const dialogOpen = ref(false)
const status = ref('')
const rejectionReason = ref('')
const updating = ref(false)
const statusLabels: Record<string, string> = {
    collected: 'Collecté',
    received: 'Reçu',
    in_analysis: 'En analyse',
    completed: 'Terminé',
    rejected: 'Rejeté',
    cancelled: 'Annulé',
}
const collectedCount = computed(
    () => specimens.value.filter((item) => item.status === 'collected').length,
)
const analysisCount = computed(
    () =>
        specimens.value.filter((item) => ['received', 'in_analysis'].includes(item.status)).length,
)

async function fetchSpecimens(page = 1, perPage = meta.value.per_page) {
    loading.value = true
    try {
        const response = await LaboratoryService.getSpecimens({
            page,
            per_page: perPage,
            search: search.value.trim() || undefined,
            unit_id: unitId.value === 'all' ? undefined : Number(unitId.value),
        })
        specimens.value = response.data
        meta.value = response.meta
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de charger les prélèvements.')
    } finally {
        loading.value = false
    }
}
function openStatus(specimen: LaboratorySpecimenRecord) {
    selected.value = specimen
    status.value = specimen.status
    rejectionReason.value = ''
    dialogOpen.value = true
}
function filterByUnit(value: string) {
    unitId.value = value
    fetchSpecimens(1)
}
async function updateStatus() {
    if (!selected.value || !status.value) return
    if (status.value === 'rejected' && !rejectionReason.value.trim()) {
        toast.error('Le motif du rejet est obligatoire.')
        return
    }
    updating.value = true
    try {
        await LaboratoryService.updateSpecimenStatus(selected.value.id, {
            status: status.value,
            notes: rejectionReason.value.trim() || undefined,
        })
        dialogOpen.value = false
        await fetchSpecimens(meta.value.current_page)
        toast.success(status.value === 'rejected'
            ? 'Prélèvement rejeté. Les analyses retournent dans la file de prélèvement.'
            : 'Statut du prélèvement mis à jour.')
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de mettre à jour le prélèvement.')
    } finally {
        updating.value = false
    }
}
onMounted(async () => {
    await fetchActiveUnits()
    await fetchSpecimens()
})
</script>

<template>
    <AdminWrapper title="Laboratoire - Prélèvements">
        <template #actions
            ><AdminListToolbar
                :search="search"
                placeholder="Patient, référence, échantillon..."
                @update:search="(value) => (search = value)"
                @search="() => fetchSpecimens(1)"
                @clear="
                    () => {
                        search = ''
                        fetchSpecimens()
                    }
                "
                ><Select
                    :model-value="unitId"
                    @update:model-value="(value) => filterByUnit(String(value))"
                    ><SelectTrigger class="w-48"
                        ><SelectValue placeholder="Toutes mes unités" /></SelectTrigger
                    ><SelectContent
                        ><SelectItem value="all">Toutes mes unités</SelectItem
                        ><SelectItem
                            v-for="unit in medicoTechnicalUnits"
                            :key="unit.id"
                            :value="String(unit.id)"
                            >{{ unit.name }}</SelectItem
                        ></SelectContent
                    ></Select
                ></AdminListToolbar
            ></template
        >
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4">
                <Droplets class="mb-2 w-4 h-4 text-slate-500" />
                <p class="text-2xl font-bold">{{ meta.total }}</p>
                <p class="text-xs text-muted-foreground">Prélèvements</p>
            </div>
            <div class="rounded-2xl border bg-card p-4">
                <Clock3 class="mb-2 w-4 h-4 text-amber-600" />
                <p class="text-2xl font-bold text-amber-600">{{ collectedCount }}</p>
                <p class="text-xs text-muted-foreground">Collectés</p>
            </div>
            <div class="rounded-2xl border bg-card p-4">
                <CheckCircle class="mb-2 w-4 h-4 text-emerald-600" />
                <p class="text-2xl font-bold text-emerald-600">{{ analysisCount }}</p>
                <p class="text-xs text-muted-foreground">En analyse</p>
            </div>
        </div>
        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table
                ><TableHeader
                    ><TableRow class="bg-muted/20"
                        ><TableHead>Patient</TableHead><TableHead>Échantillon</TableHead
                        ><TableHead>Collecté par</TableHead
                        ><TableHead>Statut</TableHead><TableHead>Actions</TableHead></TableRow
                    ></TableHeader
                ><TableBody
                    ><template v-if="loading"
                        ><TableRow v-for="item in 6" :key="item" class="animate-pulse"
                            ><TableCell v-for="column in 5" :key="column"
                                ><div
                                    class="h-4 bg-muted rounded" /></TableCell></TableRow></template
                    ><template v-else
                        ><TableRow
                            v-for="specimen in specimens"
                            :key="specimen.id"
                            class="hover:bg-muted/10"
                            ><TableCell
                                ><p class="font-medium">
                                    {{ specimen.visit?.patient?.full_name ?? `Admission #${specimen.visit_id}` }}
                                </p>
                                <code class="text-xs text-muted-foreground">{{ specimen.reference }}</code></TableCell
                            ><TableCell
                                >{{ specimen.type ?? '—' }}
                                <p class="text-xs text-muted-foreground">
                                    {{ specimen.container ?? 'Contenant non renseigné' }}
                                </p></TableCell
                            ><TableCell>{{ specimen.collector?.full_name ?? '—' }}</TableCell
                            ><TableCell
                                ><Badge variant="outline">{{
                                    statusLabels[specimen.status] ?? specimen.status
                                }}</Badge></TableCell
                            ><TableCell
                                ><div class="flex gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        title="Voir"
                                        @click="openStatus(specimen)"
                                        ><Eye class="w-4 h-4" /></Button
                                    ><Button
                                        v-if="auth.can(PermissionEnum.CREATE_LABORATORY) && !['completed', 'cancelled'].includes(specimen.status)"
                                        variant="ghost"
                                        size="icon"
                                        title="Modifier le statut"
                                        @click="openStatus(specimen)"
                                        ><Clock3 class="w-4 h-4"
                                    /></Button></div></TableCell></TableRow
                        ><TableRow v-if="!specimens.length"
                            ><TableCell colspan="5" class="py-8 text-center text-muted-foreground"
                                ><Search class="mx-auto mb-2 w-5 h-5 opacity-40" />Aucun
                                prélèvement.</TableCell
                            ></TableRow
                        ></template
                    ></TableBody
                ></Table
            >
        </div>
        <AdminServerPagination
            :total="meta.total"
            :current-page="meta.current_page"
            :last-page="meta.last_page"
            :per-page="meta.per_page"
            @page-change="(page) => fetchSpecimens(page)"
            @per-page-change="(perPage) => fetchSpecimens(1, perPage)"
        />
        <Dialog v-model:open="dialogOpen"
            ><DialogContent class="sm:max-w-md"
                ><DialogHeader
                    ><DialogTitle>Prélèvement {{ selected?.reference }}</DialogTitle
                    ><DialogDescription
                        >Suivez le cycle physique de l’échantillon.</DialogDescription
                    ></DialogHeader
                >
                <div class="space-y-4">
                    <Field
                        ><FieldLabel>Statut</FieldLabel
                        ><Select v-model="status"
                            ><SelectTrigger><SelectValue /></SelectTrigger
                            ><SelectContent
                                ><SelectItem value="collected">Collecté</SelectItem
                                ><SelectItem value="received">Reçu</SelectItem
                                ><SelectItem value="in_analysis">En analyse</SelectItem
                                ><SelectItem value="completed">Terminé</SelectItem
                                ><SelectItem value="rejected">Rejeté</SelectItem
                                ><SelectItem value="cancelled">Annulé</SelectItem></SelectContent
                            ></Select
                        ></Field
                    >
                    <Field v-if="status === 'rejected'"
                        ><FieldLabel>Motif du rejet</FieldLabel
                        ><Textarea v-model="rejectionReason" rows="4" maxlength="500" placeholder="Ex : tube coagulé, volume insuffisant, échantillon hémolysé..." /></Field
                    >
                </div>
                <DialogFooter
                    ><Button variant="outline" @click="dialogOpen = false">Fermer</Button
                    ><Button :disabled="updating || (status === 'rejected' && !rejectionReason.trim())" @click="updateStatus"
                        >Enregistrer</Button
                    ></DialogFooter
                ></DialogContent
            ></Dialog
        >
    </AdminWrapper>
</template>
