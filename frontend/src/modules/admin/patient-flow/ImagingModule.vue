<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper } from '../components'
import { Button, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { PatientFlowService } from '@/services'
import type { ImagingReportRecord, OrderV2Record } from '@/types'
import { toast } from 'vue-sonner'

const visitId = ref('')
const orderItemId = ref('')
const report = ref('')

const orders = ref<OrderV2Record[]>([])
const imagingReports = ref<ImagingReportRecord[]>([])

async function fetchOrders() {
    const response = await PatientFlowService.getOrders({ type: 'IMAGING', per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null })
    orders.value = response.data
}

async function fetchReports() {
    const response = await PatientFlowService.getImagingReports({ per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null })
    imagingReports.value = response.data
}

async function save() {
    if (!orderItemId.value) return

    try {
        await PatientFlowService.saveImagingReport(Number(orderItemId.value), { report: report.value || null, attachments: [] })
        toast.success('Rapport sauvegarde.')
        await fetchReports()
    } catch {
        toast.error('Sauvegarde impossible.')
    }
}

async function validate() {
    if (!orderItemId.value) return

    try {
        await PatientFlowService.validateImagingReport(Number(orderItemId.value))
        toast.success('Rapport valide.')
        await fetchReports()
    } catch {
        toast.error('Validation impossible.')
    }
}

onMounted(async () => {
    await Promise.all([fetchOrders(), fetchReports()])
})
</script>

<template>
    <AdminWrapper title="Imagerie">
        <div class="rounded-2xl border bg-card p-4 mb-6 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <Field>
                    <FieldLabel>ID Visite (optionnel)</FieldLabel>
                    <Input v-model="visitId" />
                </Field>
                <Field>
                    <FieldLabel>ID Order Item</FieldLabel>
                    <Input v-model="orderItemId" />
                </Field>
                <Field>
                    <FieldLabel>Rapport</FieldLabel>
                    <Input v-model="report" placeholder="Conclusion imagerie" />
                </Field>
            </div>
            <div class="flex gap-2">
                <Button variant="outline" @click="fetchOrders(); fetchReports()">Actualiser</Button>
                <Button variant="outline" @click="save">Sauvegarder</Button>
                <Button @click="validate">Valider</Button>
            </div>
            <p class="text-sm text-muted-foreground">Orders imagerie: {{ orders.length }}</p>
        </div>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>ID</TableHead>
                        <TableHead>Order Item</TableHead>
                        <TableHead>Rapport</TableHead>
                        <TableHead>Validation</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="item in imagingReports" :key="item.id">
                        <TableCell>#{{ item.id }}</TableCell>
                        <TableCell>#{{ item.order_item_id }}</TableCell>
                        <TableCell>{{ item.report ?? '-' }}</TableCell>
                        <TableCell>{{ item.validated_at ?? '-' }}</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </AdminWrapper>
</template>
