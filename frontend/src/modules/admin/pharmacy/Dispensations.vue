<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper } from '../components'
import { Button, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { PharmacyService } from '@/services'
import type { DispensationRecordV2 } from '@/types'
import { toast } from 'vue-sonner'

const visitId = ref('')
const prescriptionId = ref('')
const prescriptionItemId = ref('')
const stockId = ref('')
const quantityDispensed = ref('1')
const dispensations = ref<DispensationRecordV2[]>([])

async function fetchDispensations() {
    const response = await PharmacyService.getDispensations({ per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null })
    dispensations.value = response.data
}

async function createDispensation() {
    if (!prescriptionId.value || !prescriptionItemId.value) return
    try {
        await PharmacyService.createDispensation(Number(prescriptionId.value), {
            items: [{ prescription_item_id: Number(prescriptionItemId.value), pharmacy_stock_id: stockId.value ? Number(stockId.value) : null, quantity_dispensed: Number(quantityDispensed.value || 1) }],
        })
        toast.success('Dispensation enregistrée.')
        await fetchDispensations()
    } catch {
        toast.error('Erreur lors de la dispensation.')
    }
}

onMounted(fetchDispensations)
</script>

<template>
    <AdminWrapper title="Pharmacie - Dispensations">
        <div class="rounded-2xl border bg-card p-4 mb-6 grid grid-cols-1 md:grid-cols-5 gap-3">
            <Field><FieldLabel>ID Passage</FieldLabel><Input v-model="visitId" /></Field>
            <Field><FieldLabel>ID Prescription</FieldLabel><Input v-model="prescriptionId" /></Field>
            <Field><FieldLabel>ID Item</FieldLabel><Input v-model="prescriptionItemId" /></Field>
            <Field><FieldLabel>ID Stock</FieldLabel><Input v-model="stockId" /></Field>
            <Field><FieldLabel>Quantité</FieldLabel><Input v-model="quantityDispensed" type="number" /></Field>
            <div class="md:col-span-5 flex gap-2"><Button variant="outline" @click="fetchDispensations">Actualiser</Button><Button @click="createDispensation">Enregistrer</Button></div>
        </div>
        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader><TableRow><TableHead>ID</TableHead><TableHead>Prescription</TableHead><TableHead>Dispensé par</TableHead><TableHead>Date</TableHead></TableRow></TableHeader>
                <TableBody>
                    <TableRow v-for="dispensation in dispensations" :key="dispensation.id">
                        <TableCell>#{{ dispensation.id }}</TableCell>
                        <TableCell>#{{ dispensation.prescription_id }}</TableCell>
                        <TableCell>{{ dispensation.dispensed_by ?? '-' }}</TableCell>
                        <TableCell>{{ dispensation.dispensed_at ?? '-' }}</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </AdminWrapper>
</template>
