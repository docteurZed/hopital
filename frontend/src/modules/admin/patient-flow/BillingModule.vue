<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper, AdminServerPagination } from '../components'
import { Button, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { PatientFlowService } from '@/services'
import type { BillingRecord, PaginationMeta, PaymentRecordV2 } from '@/types'
import { formatDate } from '@/lib/utils'
import { toast } from 'vue-sonner'

const billings = ref<BillingRecord[]>([])
const payments = ref<PaymentRecordV2[]>([])

const billingsMeta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const paymentsMeta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

const visitIdForBilling = ref('')
const paymentAmount = ref('')
const paymentMethod = ref('cash')
const payerType = ref<'patient' | 'insurance' | 'other'>('patient')
const selectedBillingId = ref('')

async function fetchBillings(page = 1) {
    const response = await PatientFlowService.getBillings({ page, per_page: 10 })
    billings.value = response.data
    billingsMeta.value = response.meta
}

async function fetchPayments(page = 1) {
    const response = await PatientFlowService.getPayments({ page, per_page: 10 })
    payments.value = response.data
    paymentsMeta.value = response.meta
}

async function generateBilling() {
    if (!visitIdForBilling.value) return

    try {
        await PatientFlowService.generateBilling({ visit_id: Number(visitIdForBilling.value), context: 'unique' })
        toast.success('Facture generee.')
        visitIdForBilling.value = ''
        await fetchBillings(1)
    } catch {
        toast.error('Generation de facture impossible.')
    }
}

async function issueBilling(id: number) {
    try {
        await PatientFlowService.issueBilling(id)
        toast.success('Facture emise.')
        await fetchBillings(billingsMeta.value.current_page)
    } catch {
        toast.error('Emission impossible.')
    }
}

async function registerPayment() {
    if (!selectedBillingId.value || !paymentAmount.value) return

    try {
        await PatientFlowService.payBilling(Number(selectedBillingId.value), {
            amount: Number(paymentAmount.value),
            payer_type: payerType.value,
            payment_method: paymentMethod.value,
        })

        toast.success('Paiement enregistre.')
        paymentAmount.value = ''
        await Promise.all([fetchBillings(1), fetchPayments(1)])
    } catch {
        toast.error('Paiement invalide.')
    }
}

onMounted(async () => {
    await Promise.all([fetchBillings(), fetchPayments()])
})
</script>

<template>
    <AdminWrapper title="Facturation & Paiements">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
            <div class="rounded-2xl border bg-card p-4 space-y-3">
                <h3 class="font-semibold">Generer une facture</h3>
                <Field>
                    <FieldLabel>ID Visite</FieldLabel>
                    <Input v-model="visitIdForBilling" placeholder="Ex: 12" />
                </Field>
                <Button @click="generateBilling">Generer</Button>
            </div>

            <div class="rounded-2xl border bg-card p-4 space-y-3">
                <h3 class="font-semibold">Enregistrer un paiement</h3>
                <Field>
                    <FieldLabel>ID Facture</FieldLabel>
                    <Input v-model="selectedBillingId" placeholder="Ex: 3" />
                </Field>
                <Field>
                    <FieldLabel>Montant</FieldLabel>
                    <Input v-model="paymentAmount" placeholder="0" type="number" />
                </Field>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <Field>
                        <FieldLabel>Paye par</FieldLabel>
                        <Select v-model="payerType">
                            <SelectTrigger><SelectValue placeholder="Type" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="patient">Patient</SelectItem>
                                <SelectItem value="insurance">Assurance</SelectItem>
                                <SelectItem value="other">Autre</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                    <Field>
                        <FieldLabel>Methode</FieldLabel>
                        <Input v-model="paymentMethod" placeholder="cash, mobile_money..." />
                    </Field>
                </div>
                <Button @click="registerPayment">Enregistrer</Button>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden mb-6">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Facture</TableHead>
                        <TableHead>Visite</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Total</TableHead>
                        <TableHead>Paye</TableHead>
                        <TableHead>Reste</TableHead>
                        <TableHead>Action</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="billing in billings" :key="billing.id">
                        <TableCell>{{ billing.reference }}</TableCell>
                        <TableCell>#{{ billing.visit_id }}</TableCell>
                        <TableCell>{{ billing.status }}</TableCell>
                        <TableCell>{{ billing.total_amount }}</TableCell>
                        <TableCell>{{ billing.paid_amount }}</TableCell>
                        <TableCell>{{ billing.balance_due }}</TableCell>
                        <TableCell>
                            <Button size="sm" variant="outline" @click="issueBilling(billing.id)">Emettre</Button>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="billings.length === 0">
                        <TableCell colspan="7" class="text-center py-6 text-muted-foreground">Aucune facture.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="billingsMeta" @change="fetchBillings" />

        <div class="rounded-2xl border overflow-hidden mt-6">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Reference</TableHead>
                        <TableHead>Facture</TableHead>
                        <TableHead>Montant</TableHead>
                        <TableHead>Payer</TableHead>
                        <TableHead>Methode</TableHead>
                        <TableHead>Date</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="payment in payments" :key="payment.id">
                        <TableCell>{{ payment.reference }}</TableCell>
                        <TableCell>#{{ payment.billing_id ?? '-' }}</TableCell>
                        <TableCell>{{ payment.amount }}</TableCell>
                        <TableCell>{{ payment.payer_type }}</TableCell>
                        <TableCell>{{ payment.payment_method ?? '-' }}</TableCell>
                        <TableCell>{{ payment.paid_at ? formatDate(payment.paid_at, true) : '-' }}</TableCell>
                    </TableRow>
                    <TableRow v-if="payments.length === 0">
                        <TableCell colspan="6" class="text-center py-6 text-muted-foreground">Aucun paiement.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="paymentsMeta" @change="fetchPayments" />
    </AdminWrapper>
</template>
