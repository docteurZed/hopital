<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminServerPagination, AdminWrapper } from '../components'
import { Button, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { BillingService } from '@/services'
import type { PaginationMeta, PaymentRecordV2 } from '@/types'
import { formatDate } from '@/lib/utils'
import { toast } from 'vue-sonner'

const selectedBillingId = ref('')
const paymentAmount = ref('')
const paymentMethod = ref('cash')
const payerType = ref<'patient' | 'insurance' | 'other'>('patient')
const payments = ref<PaymentRecordV2[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

async function fetchPayments(page = 1) {
    const response = await BillingService.getPayments({ page, per_page: 10 })
    payments.value = response.data
    meta.value = response.meta
}

async function registerPayment() {
    if (!selectedBillingId.value || !paymentAmount.value) return
    try {
        await BillingService.registerPayment(Number(selectedBillingId.value), {
            amount: Number(paymentAmount.value),
            payer_type: payerType.value,
            payment_method: paymentMethod.value,
        })
        toast.success('Paiement enregistré.')
        paymentAmount.value = ''
        await fetchPayments(1)
    } catch {
        toast.error('Erreur lors de l enregistrement.')
    }
}

onMounted(fetchPayments)
</script>

<template>
    <AdminWrapper title="Finance - Paiements">
        <div class="rounded-2xl border bg-card p-4 mb-6 grid grid-cols-1 md:grid-cols-4 gap-3">
            <Field><FieldLabel>ID Facture</FieldLabel><Input v-model="selectedBillingId" /></Field>
            <Field><FieldLabel>Montant</FieldLabel><Input v-model="paymentAmount" type="number" /></Field>
            <Field>
                <FieldLabel>Payeur</FieldLabel>
                <Select v-model="payerType">
                    <SelectTrigger><SelectValue placeholder="Type" /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="patient">Patient</SelectItem>
                        <SelectItem value="insurance">Assurance</SelectItem>
                        <SelectItem value="other">Autre</SelectItem>
                    </SelectContent>
                </Select>
            </Field>
            <Field><FieldLabel>Méthode</FieldLabel><Input v-model="paymentMethod" /></Field>
            <div class="md:col-span-4 flex gap-2"><Button variant="outline" @click="fetchPayments(1)">Actualiser</Button><Button @click="registerPayment">Enregistrer</Button></div>
        </div>
        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader><TableRow><TableHead>Référence</TableHead><TableHead>Facture</TableHead><TableHead>Montant</TableHead><TableHead>Payeur</TableHead><TableHead>Méthode</TableHead><TableHead>Date</TableHead></TableRow></TableHeader>
                <TableBody>
                    <TableRow v-for="payment in payments" :key="payment.id">
                        <TableCell>{{ payment.reference }}</TableCell>
                        <TableCell>#{{ payment.billing_id ?? '-' }}</TableCell>
                        <TableCell>{{ payment.amount }}</TableCell>
                        <TableCell>{{ payment.payer_type }}</TableCell>
                        <TableCell>{{ payment.payment_method ?? '-' }}</TableCell>
                        <TableCell>{{ payment.paid_at ? formatDate(payment.paid_at, true) : '-' }}</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
        <AdminServerPagination :meta="meta" @change="fetchPayments" />
    </AdminWrapper>
</template>
