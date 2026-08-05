<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { AdminWrapper, AdminServerPagination } from '../components'
import { Button, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { PatientFlowService } from '@/services'
import type { LaboratoryResultRecord, LaboratorySpecimenRecord, OrderV2Record, PaginationMeta } from '@/types'
import { toast } from 'vue-sonner'

const labOrders = ref<OrderV2Record[]>([])
const specimens = ref<LaboratorySpecimenRecord[]>([])
const results = ref<LaboratoryResultRecord[]>([])
const specimensMeta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

const visitId = ref('')
const selectedOrderItemId = ref('')
const specimenType = ref('Sang')
const analyteName = ref('')
const analyteValue = ref('')
const conclusion = ref('')

const labOrderItems = computed(() =>
    labOrders.value.flatMap((order) => (order.items ?? []).map((item) => ({
        id: item.id,
        label: `${order.reference} / ${item.prestation_unit?.prestation?.name ?? 'Prestation'} / item #${item.id}`,
    })))
)

async function fetchOrders() {
    const response = await PatientFlowService.getOrders({ type: 'LAB', per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null })
    labOrders.value = response.data
}

async function fetchSpecimens(page = 1) {
    const response = await PatientFlowService.getLaboratorySpecimens({ page, per_page: 10, visit_id: visitId.value ? Number(visitId.value) : null })
    specimens.value = response.data
    specimensMeta.value = response.meta
}

async function fetchResults() {
    const response = await PatientFlowService.getLaboratoryResults({ per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null })
    results.value = response.data
}

async function collectSpecimen() {
    if (!visitId.value || !selectedOrderItemId.value) return

    try {
        await PatientFlowService.createLaboratorySpecimen({
            visit_id: Number(visitId.value),
            type: specimenType.value,
            order_item_ids: [Number(selectedOrderItemId.value)],
        })
        toast.success('Specimen cree.')
        await fetchSpecimens(1)
    } catch {
        toast.error('Echec creation specimen.')
    }
}

async function saveResult() {
    if (!selectedOrderItemId.value || !analyteName.value) return

    try {
        await PatientFlowService.saveLaboratoryResult(Number(selectedOrderItemId.value), {
            conclusion: conclusion.value || null,
            items: [{ analyte_name: analyteName.value, value: analyteValue.value || null }],
        })
        toast.success('Resultat enregistre.')
        await fetchResults()
    } catch {
        toast.error('Echec enregistrement resultat.')
    }
}

async function validateResult() {
    if (!selectedOrderItemId.value) return

    try {
        await PatientFlowService.validateLaboratoryResult(Number(selectedOrderItemId.value))
        toast.success('Resultat valide.')
        await fetchResults()
    } catch {
        toast.error('Validation impossible.')
    }
}

async function refreshAll() {
    await Promise.all([fetchOrders(), fetchSpecimens(), fetchResults()])
}

onMounted(refreshAll)
</script>

<template>
    <AdminWrapper title="Laboratoire">
        <div class="rounded-2xl border bg-card p-4 space-y-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <Field>
                    <FieldLabel>ID Visite (optionnel)</FieldLabel>
                    <Input v-model="visitId" placeholder="Filtrer par visite" />
                </Field>
                <Field>
                    <FieldLabel>ID Order Item</FieldLabel>
                    <Input v-model="selectedOrderItemId" placeholder="Ex: 11" />
                </Field>
                <Field>
                    <FieldLabel>Type specimen</FieldLabel>
                    <Input v-model="specimenType" />
                </Field>
            </div>
            <div class="flex gap-2 flex-wrap">
                <Button variant="outline" @click="refreshAll">Actualiser</Button>
                <Button @click="collectSpecimen">Creer specimen</Button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <Field>
                    <FieldLabel>Analyte</FieldLabel>
                    <Input v-model="analyteName" placeholder="Glycemie" />
                </Field>
                <Field>
                    <FieldLabel>Valeur</FieldLabel>
                    <Input v-model="analyteValue" placeholder="1.2" />
                </Field>
                <Field>
                    <FieldLabel>Conclusion</FieldLabel>
                    <Input v-model="conclusion" placeholder="RAS" />
                </Field>
            </div>

            <div class="flex gap-2">
                <Button variant="outline" @click="saveResult">Enregistrer resultat</Button>
                <Button @click="validateResult">Valider resultat</Button>
            </div>

            <p class="text-sm text-muted-foreground">Items LAB trouves: {{ labOrderItems.length }}</p>
        </div>

        <div class="rounded-2xl border overflow-hidden mb-6">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Specimen</TableHead>
                        <TableHead>Visite</TableHead>
                        <TableHead>Type</TableHead>
                        <TableHead>Statut</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="specimen in specimens" :key="specimen.id">
                        <TableCell>{{ specimen.reference }}</TableCell>
                        <TableCell>#{{ specimen.visit_id }}</TableCell>
                        <TableCell>{{ specimen.type ?? '-' }}</TableCell>
                        <TableCell>{{ specimen.status }}</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
        <AdminServerPagination :meta="specimensMeta" @change="fetchSpecimens" />

        <div class="rounded-2xl border overflow-hidden mt-6">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>ID</TableHead>
                        <TableHead>Order Item</TableHead>
                        <TableHead>Conclusion</TableHead>
                        <TableHead>Validation</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="result in results" :key="result.id">
                        <TableCell>#{{ result.id }}</TableCell>
                        <TableCell>#{{ result.order_item_id }}</TableCell>
                        <TableCell>{{ result.conclusion ?? '-' }}</TableCell>
                        <TableCell>{{ result.validated_at ?? '-' }}</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </AdminWrapper>
</template>
