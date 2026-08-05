<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper } from '../components'
import { Button, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { PatientFlowService } from '@/services'
import type { CareExecutionRecord, OrderV2Record } from '@/types'
import { toast } from 'vue-sonner'

const visitId = ref('')
const orderItemId = ref('')
const status = ref<'planned' | 'started' | 'completed' | 'cancelled'>('planned')
const details = ref('')

const orders = ref<OrderV2Record[]>([])
const cares = ref<CareExecutionRecord[]>([])

async function fetchOrders() {
    const response = await PatientFlowService.getOrders({ type: 'CARE', per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null })
    orders.value = response.data
}

async function fetchCareExecutions() {
    const response = await PatientFlowService.getCareExecutions({ per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null })
    cares.value = response.data
}

async function save() {
    if (!orderItemId.value) return

    try {
        await PatientFlowService.saveCareExecution(Number(orderItemId.value), { status: status.value, details: details.value || null })
        toast.success('Execution de soin enregistree.')
        await fetchCareExecutions()
    } catch {
        toast.error('Echec enregistrement.')
    }
}

onMounted(async () => {
    await Promise.all([fetchOrders(), fetchCareExecutions()])
})
</script>

<template>
    <AdminWrapper title="Soins">
        <div class="rounded-2xl border bg-card p-4 mb-6 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <Field>
                    <FieldLabel>ID Visite</FieldLabel>
                    <Input v-model="visitId" />
                </Field>
                <Field>
                    <FieldLabel>ID Order Item</FieldLabel>
                    <Input v-model="orderItemId" />
                </Field>
                <Field>
                    <FieldLabel>Statut</FieldLabel>
                    <Select v-model="status">
                        <SelectTrigger><SelectValue placeholder="Statut" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="planned">Planned</SelectItem>
                            <SelectItem value="started">Started</SelectItem>
                            <SelectItem value="completed">Completed</SelectItem>
                            <SelectItem value="cancelled">Cancelled</SelectItem>
                        </SelectContent>
                    </Select>
                </Field>
                <Field>
                    <FieldLabel>Details</FieldLabel>
                    <Input v-model="details" />
                </Field>
            </div>
            <div class="flex gap-2">
                <Button variant="outline" @click="fetchOrders(); fetchCareExecutions()">Actualiser</Button>
                <Button @click="save">Enregistrer</Button>
            </div>
            <p class="text-sm text-muted-foreground">Orders soins: {{ orders.length }}</p>
        </div>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>ID</TableHead>
                        <TableHead>Order Item</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Planifie</TableHead>
                        <TableHead>Termine</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="item in cares" :key="item.id">
                        <TableCell>#{{ item.id }}</TableCell>
                        <TableCell>#{{ item.order_item_id }}</TableCell>
                        <TableCell>{{ item.status }}</TableCell>
                        <TableCell>{{ item.planned_at ?? '-' }}</TableCell>
                        <TableCell>{{ item.completed_at ?? '-' }}</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </AdminWrapper>
</template>
