<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper } from '../components'
import { Button, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { PatientFlowService } from '@/services'
import type { DispensationRecordV2, PrescriptionRecordV2 } from '@/types'
import { toast } from 'vue-sonner'

const visitId = ref('')
const orderId = ref('')
const medicationId = ref('')
const quantity = ref('1')
const dosage = ref('')

const selectedPrescriptionId = ref('')
const selectedPrescriptionItemId = ref('')
const stockId = ref('')
const quantityDispensed = ref('1')

const prescriptions = ref<PrescriptionRecordV2[]>([])
const dispensations = ref<DispensationRecordV2[]>([])

async function fetchData() {
    const [presRes, dspRes] = await Promise.all([
        PatientFlowService.getPharmacyPrescriptions({ per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null }),
        PatientFlowService.getPharmacyDispensations({ per_page: 50, visit_id: visitId.value ? Number(visitId.value) : null }),
    ])

    prescriptions.value = presRes.data
    dispensations.value = dspRes.data
}

async function createPrescription() {
    if (!visitId.value) return

    try {
        await PatientFlowService.createPharmacyPrescription({
            visit_id: Number(visitId.value),
            order_id: orderId.value ? Number(orderId.value) : null,
            items: [
                {
                    medication_id: medicationId.value ? Number(medicationId.value) : null,
                    quantity: Number(quantity.value || 1),
                    dosage: dosage.value || null,
                },
            ],
        })

        toast.success('Prescription creee.')
        await fetchData()
    } catch {
        toast.error('Echec creation prescription.')
    }
}

async function createDispensation() {
    if (!selectedPrescriptionId.value || !selectedPrescriptionItemId.value) return

    try {
        await PatientFlowService.createDispensation(Number(selectedPrescriptionId.value), {
            items: [
                {
                    prescription_item_id: Number(selectedPrescriptionItemId.value),
                    pharmacy_stock_id: stockId.value ? Number(stockId.value) : null,
                    quantity_dispensed: Number(quantityDispensed.value || 1),
                },
            ],
        })

        toast.success('Dispensation enregistree.')
        await fetchData()
    } catch {
        toast.error('Echec dispensation.')
    }
}

onMounted(fetchData)
</script>

<template>
    <AdminWrapper title="Pharmacie">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
            <div class="rounded-2xl border bg-card p-4 space-y-3">
                <h3 class="font-semibold">Nouvelle prescription</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <Field>
                        <FieldLabel>ID Visite</FieldLabel>
                        <Input v-model="visitId" />
                    </Field>
                    <Field>
                        <FieldLabel>ID Order (optionnel)</FieldLabel>
                        <Input v-model="orderId" />
                    </Field>
                    <Field>
                        <FieldLabel>ID Medicament</FieldLabel>
                        <Input v-model="medicationId" />
                    </Field>
                    <Field>
                        <FieldLabel>Quantite</FieldLabel>
                        <Input v-model="quantity" type="number" />
                    </Field>
                    <Field>
                        <FieldLabel>Posologie</FieldLabel>
                        <Input v-model="dosage" />
                    </Field>
                </div>
                <Button @click="createPrescription">Creer</Button>
            </div>

            <div class="rounded-2xl border bg-card p-4 space-y-3">
                <h3 class="font-semibold">Dispensation</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <Field>
                        <FieldLabel>ID Prescription</FieldLabel>
                        <Input v-model="selectedPrescriptionId" />
                    </Field>
                    <Field>
                        <FieldLabel>ID Prescription Item</FieldLabel>
                        <Input v-model="selectedPrescriptionItemId" />
                    </Field>
                    <Field>
                        <FieldLabel>ID Stock (optionnel)</FieldLabel>
                        <Input v-model="stockId" />
                    </Field>
                    <Field>
                        <FieldLabel>Quantite</FieldLabel>
                        <Input v-model="quantityDispensed" type="number" />
                    </Field>
                </div>
                <Button @click="createDispensation">Enregistrer</Button>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden mb-6">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>ID</TableHead>
                        <TableHead>Visite</TableHead>
                        <TableHead>Prescripteur</TableHead>
                        <TableHead>Nb items</TableHead>
                    </TableRow>
                </TableHeader>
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

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>ID</TableHead>
                        <TableHead>Prescription</TableHead>
                        <TableHead>Dispense par</TableHead>
                        <TableHead>Date</TableHead>
                    </TableRow>
                </TableHeader>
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
