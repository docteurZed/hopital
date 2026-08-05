<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper } from '../components'
import { Button, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { PharmacyService } from '@/services'

const unitId = ref('')
const stocks = ref<any[]>([])

async function fetchStocks() {
    const response = await PharmacyService.getStocks({ per_page: 50, unit_id: unitId.value ? Number(unitId.value) : null })
    stocks.value = response.data
}

onMounted(fetchStocks)
</script>

<template>
    <AdminWrapper title="Pharmacie - Stocks">
        <div class="rounded-2xl border bg-card p-4 mb-6 flex gap-3 items-end">
            <Field class="flex-1"><FieldLabel>ID Unité</FieldLabel><Input v-model="unitId" /></Field>
            <Button variant="outline" @click="fetchStocks">Actualiser</Button>
        </div>
        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader><TableRow><TableHead>ID</TableHead><TableHead>Unité</TableHead><TableHead>Médicament</TableHead><TableHead>Stock</TableHead><TableHead>Seuil</TableHead></TableRow></TableHeader>
                <TableBody>
                    <TableRow v-for="stock in stocks" :key="stock.id">
                        <TableCell>#{{ stock.id }}</TableCell>
                        <TableCell>{{ stock.unit?.name ?? '-' }}</TableCell>
                        <TableCell>{{ stock.medication?.name ?? '-' }}</TableCell>
                        <TableCell>{{ stock.quantity_on_hand ?? '-' }}</TableCell>
                        <TableCell>{{ stock.reorder_level ?? '-' }}</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </AdminWrapper>
</template>
