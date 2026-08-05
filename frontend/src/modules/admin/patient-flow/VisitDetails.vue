<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { AdminWrapper } from '../components'
import { Badge, Button, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { usePatientFlow, usePrestationUnits, useUnits } from '@/composables'
import type { OrderTypeV2 } from '@/types'
import { ORDER_V2_TYPE_LABELS, VISIT_V2_STATUS_LABELS } from '@/types'
import { formatDate } from '@/lib/utils'
import { toast } from 'vue-sonner'

const route = useRoute()
const visitId = computed(() => Number(route.params.id))

const { fetchVisits, visitQuery, visits, createOrder } = usePatientFlow()
const { fetchPrestationUnits, prestationUnits } = usePrestationUnits()
const { fetchActiveUnits, activeUnits } = useUnits()

const loading = ref(false)
const orderType = ref<OrderTypeV2>('CONSULTATION')
const destinationUnitId = ref<string>('')
const prestationUnitId = ref<string>('')

const visit = computed(() => visits.value.find((v) => v.id === visitId.value) ?? null)
const orderTypeOptions = Object.entries(ORDER_V2_TYPE_LABELS).map(([value, label]) => ({ value: value as OrderTypeV2, label }))
const unitOptions = computed(() => activeUnits.value.map((u) => ({ value: String(u.id), label: u.name })))

const prestationUnitOptions = computed(() => {
    return prestationUnits.value
        .filter((item) => {
            if (!destinationUnitId.value) return true
            return String(item.unit?.id ?? '') === destinationUnitId.value
        })
        .map((item) => ({ value: String(item.id), label: `${item.prestation?.name} (${item.unit?.name ?? 'Unité'})` }))
})

async function addOrder() {
    if (!visit.value || !prestationUnitId.value) {
        toast.error('Sélectionnez une prestation.')
        return
    }

    loading.value = true

    try {
        await createOrder({
            visit_id: visit.value.id,
            destination_unit_id: destinationUnitId.value ? Number(destinationUnitId.value) : null,
            type: orderType.value,
            items: [
                {
                    prestation_unit_id: Number(prestationUnitId.value),
                    quantity: 1,
                },
            ],
        })

        await fetchVisit()
        toast.success('Order ajouté à la visite.')
    } catch {
        toast.error('Erreur lors de la création de l\'order.')
    } finally {
        loading.value = false
    }
}

async function fetchVisit() {
    await fetchVisits({ ...visitQuery.value, page: 1, per_page: 50 })
}

onMounted(async () => {
    await Promise.all([
        fetchVisit(),
        fetchPrestationUnits({ per_page: 100 }),
        fetchActiveUnits(),
    ])
})
</script>

<template>
    <AdminWrapper :title="`Visite ${visit?.reference ?? '#' + visitId}`">
        <div v-if="visit" class="space-y-5">
            <div class="rounded-2xl border bg-card p-4 grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <p class="text-xs text-muted-foreground">Patient</p>
                    <p class="font-semibold">{{ visit.patient?.full_name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">Statut</p>
                    <Badge variant="outline">{{ VISIT_V2_STATUS_LABELS[visit.status] }}</Badge>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">Arrivée</p>
                    <p>{{ visit.arrival_at ? formatDate(visit.arrival_at, true) : '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">Clôture</p>
                    <p>{{ visit.closed_at ? formatDate(visit.closed_at, true) : '—' }}</p>
                </div>
            </div>

            <div class="rounded-2xl border bg-card p-4 space-y-4">
                <h3 class="font-semibold">Ajouter un order</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <Field>
                        <FieldLabel>Type</FieldLabel>
                        <Select v-model="orderType">
                            <SelectTrigger><SelectValue placeholder="Type" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="option in orderTypeOptions" :key="option.value" :value="option.value">{{ option.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>

                    <Field>
                        <FieldLabel>Unité destination</FieldLabel>
                        <Select v-model="destinationUnitId">
                            <SelectTrigger><SelectValue placeholder="Unité" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="unit in unitOptions" :key="unit.value" :value="unit.value">{{ unit.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>

                    <Field>
                        <FieldLabel>Prestation</FieldLabel>
                        <Select v-model="prestationUnitId">
                            <SelectTrigger><SelectValue placeholder="Prestation" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="item in prestationUnitOptions" :key="item.value" :value="item.value">{{ item.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                </div>
                <Button :disabled="loading" @click="addOrder">Créer order</Button>
            </div>

            <div class="rounded-2xl border overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Order</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Statut</TableHead>
                            <TableHead>Items</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="order in (visit.orders ?? [])" :key="order.id">
                            <TableCell class="font-medium">{{ order.reference }}</TableCell>
                            <TableCell>{{ ORDER_V2_TYPE_LABELS[order.type] }}</TableCell>
                            <TableCell><Badge variant="outline">{{ order.status }}</Badge></TableCell>
                            <TableCell>{{ order.items?.length ?? 0 }}</TableCell>
                        </TableRow>
                        <TableRow v-if="(visit.orders ?? []).length === 0">
                            <TableCell colspan="4" class="text-center text-muted-foreground py-6">Aucun order pour cette visite.</TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>
        </div>

        <div v-else class="rounded-2xl border bg-card p-8 text-sm text-muted-foreground">Chargement de la visite...</div>
    </AdminWrapper>
</template>
