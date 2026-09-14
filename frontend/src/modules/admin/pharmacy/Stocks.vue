<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { AdminWrapper, AdminServerPagination } from '../components'
import { Badge, Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Switch, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { MedicationsService, PharmacyService } from '@/services'
import type { PaginationMeta, PharmacyStockRecord } from '@/types'
import { toast } from 'vue-sonner'
import { History, Package, Plus, TriangleAlert } from 'lucide-vue-next'

const stocks = ref<PharmacyStockRecord[]>([])
const loading = ref(false)
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const lowStockOnly = ref(false)

const dialogOpen = ref(false)
const editingId = ref<number | null>(null)
const medicationSearch = ref('')
const medicationResults = ref<any[]>([])
const searchingMedications = ref(false)
const movementDialogOpen = ref(false)
const movements = ref<any[]>([])
const movementsLoading = ref(false)
const movementStock = ref<PharmacyStockRecord | null>(null)
const form = ref({ medication_id: '', batch_number: '', expiry_date: '', quantity_on_hand: '0', unit_cost: '0', unit_price: '0', notes: '' })

function medicationLabel(medication: any) {
    return [medication.brand?.name, medication.dci?.name, medication.dose].filter(Boolean).join(' ') || medication.code
}

async function fetchStocks(page = 1) {
    loading.value = true
    try {
        const response = await PharmacyService.getStocks({ page, per_page: meta.value.per_page, low_stock: lowStockOnly.value || undefined })
        stocks.value = response.data
        meta.value = response.meta
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de charger le stock.') }
    finally { loading.value = false }
}

async function searchMedications() {
    searchingMedications.value = true
    try {
        const response = await MedicationsService.searchActiveMedications(medicationSearch.value.trim(), 1, 20)
        medicationResults.value = response.data
    } finally { searchingMedications.value = false }
}

function openCreate() {
    editingId.value = null
    form.value = { medication_id: '', batch_number: '', expiry_date: '', quantity_on_hand: '0', unit_cost: '0', unit_price: '0', notes: '' }
    medicationSearch.value = ''
    medicationResults.value = []
    dialogOpen.value = true
}

function openEdit(stock: PharmacyStockRecord) {
    editingId.value = stock.id
    form.value = {
        medication_id: String(stock.medication_id),
        batch_number: stock.batch_number ?? '',
        expiry_date: stock.expiry_date ?? '',
        quantity_on_hand: String(stock.quantity_on_hand),
        unit_cost: String(stock.unit_cost),
        unit_price: String(stock.unit_price),
        notes: stock.notes ?? '',
    }
    dialogOpen.value = true
}

async function openMovements(stock: PharmacyStockRecord) {
    movementStock.value = stock
    movementDialogOpen.value = true
    movementsLoading.value = true
    try { movements.value = await PharmacyService.getStockMovements(stock.id) }
    catch (error: any) { toast.error(error?.message ?? 'Impossible de charger les mouvements de stock.') }
    finally { movementsLoading.value = false }
}

function movementLabel(type: string) { return ({ receipt: 'Entrée', adjustment: 'Correction', dispensation: 'Délivrance', issuance: 'Délivrance consommable' } as Record<string, string>)[type] ?? type }

async function save() {
    if (!editingId.value && !form.value.medication_id) { toast.error('Sélectionnez un médicament.'); return }
    const payload = {
        medication_id: form.value.medication_id ? Number(form.value.medication_id) : undefined,
        batch_number: form.value.batch_number || null,
        expiry_date: form.value.expiry_date || null,
        quantity_on_hand: Number(form.value.quantity_on_hand || 0),
        unit_cost: Number(form.value.unit_cost || 0),
        unit_price: Number(form.value.unit_price || 0),
        notes: form.value.notes || null,
    }
    try {
        if (editingId.value) await PharmacyService.updateStock(editingId.value, payload)
        else await PharmacyService.createStock(payload)
        dialogOpen.value = false
        await fetchStocks(meta.value.current_page)
        toast.success('Stock enregistré.')
    } catch (error: any) { toast.error(error?.message ?? 'Impossible d’enregistrer ce stock.') }
}

const isLowStock = (stock: PharmacyStockRecord) => Number(stock.quantity_on_hand) <= 10
const isExpiringSoon = (stock: PharmacyStockRecord) => !!stock.expiry_date && new Date(stock.expiry_date).getTime() - Date.now() < 30 * 24 * 60 * 60 * 1000

onMounted(() => fetchStocks())
</script>

<template>
    <AdminWrapper title="Pharmacie - Stock des médicaments">
        <template #actions>
            <label class="flex items-center gap-2 text-sm mr-2"><Switch v-model="lowStockOnly" @update:model-value="fetchStocks(1)" /> Stock faible uniquement</label>
            <Button class="gap-2" @click="openCreate"><Plus class="w-4 h-4" /> Entrée de stock</Button>
        </template>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20">
                        <TableHead>Médicament</TableHead>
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
                            <TableCell>
                                <p class="font-medium">{{ medicationLabel(stock.medication ?? {}) }}</p>
                                <code class="text-xs text-muted-foreground">{{ stock.medication?.code }}</code>
                            </TableCell>
                            <TableCell class="text-sm">{{ stock.batch_number ?? '—' }}</TableCell>
                            <TableCell class="text-sm"><span :class="isExpiringSoon(stock) ? 'text-destructive font-medium' : ''">{{ stock.expiry_date ?? '—' }}</span></TableCell>
                            <TableCell><Badge :variant="isLowStock(stock) ? 'destructive' : 'outline'" class="gap-1"><TriangleAlert v-if="isLowStock(stock)" class="w-3 h-3" />{{ stock.quantity_on_hand }}</Badge></TableCell>
                            <TableCell class="text-sm">{{ stock.unit_cost }}</TableCell>
                            <TableCell class="text-sm font-medium">{{ stock.unit_price }}</TableCell>
                            <TableCell><div class="flex gap-1"><Button variant="ghost" size="icon" title="Historique des mouvements" @click="openMovements(stock)"><History class="w-4 h-4" /></Button><Button variant="ghost" size="sm" @click="openEdit(stock)">Modifier</Button></div></TableCell>
                        </TableRow>
                        <TableRow v-if="!stocks.length"><TableCell colspan="7" class="py-8 text-center text-muted-foreground"><Package class="mx-auto mb-2 w-5 h-5 opacity-40" />Aucune entrée de stock.</TableCell></TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page" :per-page="meta.per_page" @page-change="(page) => fetchStocks(page)" @per-page-change="(perPage) => { meta.per_page = perPage; fetchStocks(1) }" />

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ editingId ? 'Modifier le stock' : 'Nouvelle entrée de stock' }}</DialogTitle>
                    <DialogDescription>Renseignez la quantité reçue et les prix d’achat/vente de ce médicament.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4">
                    <Field v-if="!editingId">
                        <FieldLabel>Médicament</FieldLabel>
                        <Input v-model="medicationSearch" placeholder="Rechercher un médicament..." @input="searchMedications" />
                        <div v-if="medicationResults.length" class="mt-2 max-h-40 overflow-y-auto rounded-lg border divide-y">
                            <button v-for="medication in medicationResults" :key="medication.id" type="button" class="w-full p-2 text-left text-sm hover:bg-muted/40" :class="form.medication_id === String(medication.id) ? 'bg-primary/5' : ''" @click="form.medication_id = String(medication.id)">
                                {{ medicationLabel(medication) }}
                            </button>
                        </div>
                    </Field>
                    <div class="grid grid-cols-2 gap-3">
                        <Field><FieldLabel>N° de lot</FieldLabel><Input v-model="form.batch_number" /></Field>
                        <Field><FieldLabel>Péremption</FieldLabel><Input v-model="form.expiry_date" type="date" /></Field>
                        <Field><FieldLabel>Quantité</FieldLabel><Input v-model="form.quantity_on_hand" type="number" min="0" /></Field>
                        <Field><FieldLabel>Prix d’achat</FieldLabel><Input v-model="form.unit_cost" type="number" min="0" step="0.01" /></Field>
                        <Field class="col-span-2"><FieldLabel>Prix de vente (facturé au patient)</FieldLabel><Input v-model="form.unit_price" type="number" min="0" step="0.01" /></Field>
                    </div>
                    <Field><FieldLabel>Notes</FieldLabel><Input v-model="form.notes" /></Field>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="dialogOpen = false">Annuler</Button>
                    <Button @click="save">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
        <Dialog v-model:open="movementDialogOpen">
            <DialogContent class="sm:max-w-2xl"><DialogHeader><DialogTitle>Historique du lot</DialogTitle><DialogDescription>{{ movementStock ? medicationLabel(movementStock.medication ?? {}) : '' }} · Lot {{ movementStock?.batch_number ?? 'sans numéro' }}</DialogDescription></DialogHeader><div v-if="movementsLoading" class="py-6 text-sm text-muted-foreground">Chargement des mouvements...</div><div v-else-if="!movements.length" class="border border-dashed py-6 text-center text-sm text-muted-foreground">Aucun mouvement enregistré pour ce lot.</div><div v-else class="max-h-80 space-y-2 overflow-y-auto"><div v-for="movement in movements" :key="movement.id" class="flex items-center justify-between gap-3 border p-3"><div><p class="text-sm font-medium">{{ movementLabel(movement.movement_type) }} <span :class="movement.quantity >= 0 ? 'text-emerald-600' : 'text-destructive'">{{ movement.quantity >= 0 ? '+' : '' }}{{ movement.quantity }}</span></p><p class="text-xs text-muted-foreground">{{ movement.reason ?? 'Sans motif' }} · {{ new Date(movement.occurred_at).toLocaleString('fr-FR') }}</p></div><div class="text-right text-xs text-muted-foreground"><p>{{ movement.quantity_before }} → {{ movement.quantity_after }}</p><p>{{ movement.recorder?.full_name ?? 'Système' }}</p></div></div></div><DialogFooter><Button variant="outline" @click="movementDialogOpen = false">Fermer</Button></DialogFooter></DialogContent>
        </Dialog>
    </AdminWrapper>
</template>

