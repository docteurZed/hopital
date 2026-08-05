<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminServerPagination, AdminWrapper } from '../components'
import { Button, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { BillingService } from '@/services'
import type { BillingRecord, PaginationMeta } from '@/types'
import { toast } from 'vue-sonner'

const visitIdForBilling = ref('')
const billings = ref<BillingRecord[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

async function fetchBills(page = 1) {
    const response = await BillingService.getBills({ page, per_page: 10 })
    billings.value = response.data
    meta.value = response.meta
}

async function generateBilling() {
    if (!visitIdForBilling.value) return
    try {
        await BillingService.generateBill({ visit_id: Number(visitIdForBilling.value), context: 'unique' })
        toast.success('Facture générée.')
        visitIdForBilling.value = ''
        await fetchBills(1)
    } catch {
        toast.error('Erreur lors de la génération.')
    }
}

async function issueBilling(id: number) {
    try {
        await BillingService.issueBill(id)
        toast.success('Facture émise.')
        await fetchBills(meta.value.current_page)
    } catch {
        toast.error('Erreur lors de l émission.')
    }
}

onMounted(fetchBills)
</script>

<template>
    <AdminWrapper title="Facturation - Factures">
        <div class="rounded-2xl border bg-card p-4 mb-6 flex gap-3 items-end">
            <Field class="flex-1"><FieldLabel>ID Passage</FieldLabel><Input v-model="visitIdForBilling" placeholder="Ex: 12" /></Field>
            <Button variant="outline" @click="fetchBills(1)">Actualiser</Button>
            <Button @click="generateBilling">Générer</Button>
        </div>
        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader><TableRow><TableHead>Facture</TableHead><TableHead>Passage</TableHead><TableHead>Statut</TableHead><TableHead>Total</TableHead><TableHead>Payé</TableHead><TableHead>Reste</TableHead><TableHead>Action</TableHead></TableRow></TableHeader>
                <TableBody>
                    <TableRow v-for="billing in billings" :key="billing.id">
                        <TableCell>{{ billing.reference }}</TableCell>
                        <TableCell>#{{ billing.visit_id }}</TableCell>
                        <TableCell>{{ billing.status }}</TableCell>
                        <TableCell>{{ billing.total_amount }}</TableCell>
                        <TableCell>{{ billing.paid_amount }}</TableCell>
                        <TableCell>{{ billing.balance_due }}</TableCell>
                        <TableCell><Button size="sm" variant="outline" @click="issueBilling(billing.id)">Émettre</Button></TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
        <AdminServerPagination :meta="meta" @change="fetchBills" />
    </AdminWrapper>
</template>
