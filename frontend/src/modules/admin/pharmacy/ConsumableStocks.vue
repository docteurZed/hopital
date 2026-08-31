<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { AdminWrapper, AdminServerPagination } from '../components'
import { Badge, Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { ConsumablesService } from '@/services'
import type { ConsumableIssuanceRecord, ConsumableRecord, ConsumableStockRecord, PaginationMeta } from '@/types'
import { toast } from 'vue-sonner'
import { Package, Plus, TriangleAlert } from 'lucide-vue-next'

const stocks = ref<ConsumableStockRecord[]>([])
const consumables = ref<ConsumableRecord[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const loading = ref(false)

const dialogOpen = ref(false)
const editingId = ref<number | null>(null)
const form = ref({ consumable_id: '', batch_number: '', expiry_date: '', quantity_on_hand: '0', unit_cost: '0', unit_price: '0' })

const issueVisitId = ref('')
const issueStockId = ref('')
const issueQuantity = ref('1')
const issuances = ref<ConsumableIssuanceRecord[]>([])
const selectedIssueStock = computed(() => stocks.value.find((stock) => stock.id === Number(issueStockId.value)))

async function fetchStocks(page = 1) {
    loading.value = true
    try {
        const response = await ConsumablesService.getStocks({ page, per_page: meta.value.per_page })
        stocks.value = response.data
        meta.value = response.meta
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de charger le stock.') }
    finally { loading.value = false }
}

async function fetchConsumables() {
    const response = await ConsumablesService.getAll({ per_page: 100, is_active: true })
    consumables.value = response.data
}

async function fetchIssuances() {
    const response = await ConsumablesService.getIssuances({ per_page: 20 })
    issuances.value = response.data
}

function openCreate() {
    editingId.value = null
    form.value = { consumable_id: '', batch_number: '', expiry_date: '', quantity_on_hand: '0', unit_cost: '0', unit_price: '0' }
    dialogOpen.value = true
}

function openEdit(stock: ConsumableStockRecord) {
    editingId.value = stock.id
    form.value = { consumable_id: String(stock.consumable_id), batch_number: stock.batch_number ?? '', expiry_date: stock.expiry_date ?? '', quantity_on_hand: String(stock.quantity_on_hand), unit_cost: String(stock.unit_cost), unit_price: String(stock.unit_price) }
    dialogOpen.value = true
}

async function save() {
    if (!editingId.value && !form.value.consumable_id) { toast.error('Sélectionnez un consommable.'); return }
    const payload = {
        consumable_id: form.value.consumable_id ? Number(form.value.consumable_id) : undefined,
        batch_number: form.value.batch_number || null,
        expiry_date: form.value.expiry_date || null,
        quantity_on_hand: Number(form.value.quantity_on_hand || 0),
        unit_cost: Number(form.value.unit_cost || 0),
        unit_price: Number(form.value.unit_price || 0),
    }
    try {
        if (editingId.value) await ConsumablesService.updateStock(editingId.value, payload)
        else await ConsumablesService.createStock(payload)
        dialogOpen.value = false
        await fetchStocks(meta.value.current_page)
        toast.success('Stock enregistré.')
    } catch (error: any) { toast.error(error?.message ?? 'Impossible d’enregistrer ce stock.') }
}

async function issueToVisit() {
    if (!issueVisitId.value || !issueStockId.value) { toast.error('Indiquez la visite et le consommable.'); return }
    try {
        await ConsumablesService.issue({ visit_id: Number(issueVisitId.value), items: [{ consumable_stock_id: Number(issueStockId.value), quantity: Number(issueQuantity.value || 1) }] })
        toast.success('Consommable délivré et facturé au patient.')
        await Promise.all([fetchStocks(meta.value.current_page), fetchIssuances()])
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de délivrer ce consommable.') }
}

const isLowStock = (stock: ConsumableStockRecord) => Number(stock.quantity_on_hand) <= 10

onMounted(() => { fetchStocks(); fetchConsumables(); fetchIssuances() })
</script>

<template>
    <AdminWrapper title="Pharmacie - Stock des consommables">
        <template #actions>
            <Button class="gap-2" @click="openCreate"><Plus class="w-4 h-4" /> Entrée de stock</Button>
        </template>

        <div class="rounded-2xl border bg-card p-4 mb-6 space-y-3">
            <h3 class="text-sm font-semibold">Délivrer à un patient</h3>
            <p class="text-xs text-muted-foreground">Déduit le stock et facture directement le patient sur sa visite en cours, sans passer par une prescription.</p>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <Field><FieldLabel>ID Admission (visite)</FieldLabel><Input v-model="issueVisitId" /></Field>
                <Field class="md:col-span-2">
                    <FieldLabel>Consommable</FieldLabel>
                    <Select v-model="issueStockId">
                        <SelectTrigger><SelectValue placeholder="Choisir un consommable disponible" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="stock in stocks" :key="stock.id" :value="String(stock.id)">{{ stock.consumable?.name }} — {{ stock.quantity_on_hand }} dispo — {{ stock.unit_price }}</SelectItem>
                        </SelectContent>
                    </Select>
                </Field>
                <Field><FieldLabel>Quantité</FieldLabel><Input v-model="issueQuantity" type="number" min="1" /></Field>
            </div>
            <p v-if="selectedIssueStock" class="text-sm text-muted-foreground">Total à facturer : <span class="font-semibold text-foreground">{{ (Number(issueQuantity || 0) * selectedIssueStock.unit_price).toFixed(2) }}</span></p>
            <Button @click="issueToVisit">Délivrer et facturer</Button>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm mb-6">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20">
                        <TableHead>Consommable</TableHead>
                        <TableHead>Lot</TableHead>
                        <TableHead>Péremption</TableHead>
                        <TableHead>Quantité</TableHead>
                        <TableHead>Prix d’achat</TableHead>
                        <TableHead>Prix de vente</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="loading"><TableCell colspan="7" class="py-8 text-center text-muted-foreground">Chargement...</TableCell></TableRow>
                    <template v-else>
                        <TableRow v-for="stock in stocks" :key="stock.id">
                            <TableCell class="font-medium">{{ stock.consumable?.name }}</TableCell>
                            <TableCell class="text-sm">{{ stock.batch_number ?? '—' }}</TableCell>
                            <TableCell class="text-sm">{{ stock.expiry_date ?? '—' }}</TableCell>
                            <TableCell><Badge :variant="isLowStock(stock) ? 'destructive' : 'outline'" class="gap-1"><TriangleAlert v-if="isLowStock(stock)" class="w-3 h-3" />{{ stock.quantity_on_hand }}</Badge></TableCell>
                            <TableCell class="text-sm">{{ stock.unit_cost }}</TableCell>
                            <TableCell class="text-sm font-medium">{{ stock.unit_price }}</TableCell>
                            <TableCell><Button variant="ghost" size="sm" @click="openEdit(stock)">Modifier</Button></TableCell>
                        </TableRow>
                        <TableRow v-if="!stocks.length"><TableCell colspan="7" class="py-8 text-center text-muted-foreground"><Package class="mx-auto mb-2 w-5 h-5 opacity-40" />Aucune entrée de stock.</TableCell></TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page" :per-page="meta.per_page" @page-change="(page) => fetchStocks(page)" @per-page-change="(perPage) => { meta.per_page = perPage; fetchStocks(1) }" />

        <div class="rounded-2xl border overflow-hidden shadow-sm mt-6">
            <Table>
                <TableHeader><TableRow class="bg-muted/20"><TableHead>Visite</TableHead><TableHead>Délivré par</TableHead><TableHead>Consommables</TableHead><TableHead>Date</TableHead></TableRow></TableHeader>
                <TableBody>
                    <TableRow v-for="issuance in issuances" :key="issuance.id">
                        <TableCell>#{{ issuance.visit_id }} — {{ issuance.visit?.patient?.full_name ?? '—' }}</TableCell>
                        <TableCell>{{ issuance.issuer?.full_name ?? '—' }}</TableCell>
                        <TableCell class="text-sm"><Badge v-for="item in issuance.items" :key="item.id" variant="outline" class="mr-1">{{ item.stock?.consumable?.name }} × {{ item.quantity }}</Badge></TableCell>
                        <TableCell>{{ issuance.issued_at ?? '—' }}</TableCell>
                    </TableRow>
                    <TableRow v-if="!issuances.length"><TableCell colspan="4" class="py-8 text-center text-muted-foreground">Aucune délivrance enregistrée.</TableCell></TableRow>
                </TableBody>
            </Table>
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ editingId ? 'Modifier le stock' : 'Nouvelle entrée de stock' }}</DialogTitle>
                    <DialogDescription>Renseignez la quantité reçue et les prix d’achat/vente de ce consommable.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4">
                    <Field v-if="!editingId">
                        <FieldLabel>Consommable</FieldLabel>
                        <Select v-model="form.consumable_id">
                            <SelectTrigger><SelectValue placeholder="Choisir un consommable" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="consumable in consumables" :key="consumable.id" :value="String(consumable.id)">{{ consumable.name }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                    <div class="grid grid-cols-2 gap-3">
                        <Field><FieldLabel>N° de lot</FieldLabel><Input v-model="form.batch_number" /></Field>
                        <Field><FieldLabel>Péremption</FieldLabel><Input v-model="form.expiry_date" type="date" /></Field>
                        <Field><FieldLabel>Quantité</FieldLabel><Input v-model="form.quantity_on_hand" type="number" min="0" /></Field>
                        <Field><FieldLabel>Prix d’achat</FieldLabel><Input v-model="form.unit_cost" type="number" min="0" step="0.01" /></Field>
                        <Field class="col-span-2"><FieldLabel>Prix de vente (facturé au patient)</FieldLabel><Input v-model="form.unit_price" type="number" min="0" step="0.01" /></Field>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="dialogOpen = false">Annuler</Button>
                    <Button @click="save">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
