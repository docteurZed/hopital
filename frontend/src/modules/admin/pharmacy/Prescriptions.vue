<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper } from '../components'
import { Button, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { PharmacyService } from '@/services'
import type { PrescriptionRecordV2 } from '@/types'
import { toast } from 'vue-sonner'

const visitId = ref('')
const orderId = ref('')
const medicationId = ref('')
const quantity = ref('1')
const dosage = ref('')
const prescriptions = ref<PrescriptionRecordV2[]>([])

async function fetchPrescriptions() {
    const response = await PharmacyService.getPrescriptions({ per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null })
    prescriptions.value = response.data
}

async function createPrescription() {
    if (!visitId.value) return
    try {
        await PharmacyService.createPrescription({
            visit_id: Number(visitId.value),
            order_id: orderId.value ? Number(orderId.value) : null,
            items: [{ medication_id: medicationId.value ? Number(medicationId.value) : null, quantity: Number(quantity.value || 1), dosage: dosage.value || null }],
        })
        toast.success('Prescription créée.')
        await fetchPrescriptions()
    } catch {
        toast.error('Erreur lors de la création.')
    }
}

onMounted(fetchPrescriptions)
</script>

<template>
    <AdminWrapper title="Pharmacie - Prescriptions">
        <div class="rounded-2xl border bg-card p-4 mb-6 grid grid-cols-1 md:grid-cols-5 gap-3">
            <Field><FieldLabel>ID Passage</FieldLabel><Input v-model="visitId" /></Field>
            <Field><FieldLabel>ID Ordre</FieldLabel><Input v-model="orderId" /></Field>
            <Field><FieldLabel>ID Médicament</FieldLabel><Input v-model="medicationId" /></Field>
            <Field><FieldLabel>Quantité</FieldLabel><Input v-model="quantity" type="number" /></Field>
            <Field><FieldLabel>Posologie</FieldLabel><Input v-model="dosage" /></Field>
            <div class="md:col-span-5 flex gap-2"><Button variant="outline" @click="fetchPrescriptions">Actualiser</Button><Button @click="createPrescription">Créer</Button></div>
        </div>
        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader><TableRow><TableHead>ID</TableHead><TableHead>Passage</TableHead><TableHead>Prescripteur</TableHead><TableHead>Nb items</TableHead></TableRow></TableHeader>
                <TableBody>
                    <TableRow v-for="prescription in prescriptions" :key="prescription.id">
                        <TableCell>#{{ prescription.id }}</TableCell>
                        <TableCell>#{{ prescription.visit_id }}</TableCell>
                        <TableCell>{{ prescription.prescribed_by ?? '-' }}</TableCell>
                        <TableCell>{{ prescription.items?.length ?? 0 }}</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </AdminWrapper>
</template>
