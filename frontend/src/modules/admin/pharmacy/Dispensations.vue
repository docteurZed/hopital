<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { Badge, Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow, Textarea } from '@/components'
import { usePatients, useVisits } from '@/composables'
import { ConsumablesService, PharmacyService } from '@/services'
import type { ConsumableStockRecord, DispensationRecord, PaginationMeta, PharmacyStockRecord, PrescriptionRecord } from '@/types'
import { FileText, PillBottle, Plus, Search, Trash2, UserRound } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

type LineType = 'medication' | 'consumable'
const DIRECT_DISPENSATION = 'direct'

interface DispenseLine {
    type: LineType
    stock_id: string
    quantity: string
    prescription_item_id: number | null
}

const open = ref(false)
const submitting = ref(false)
const loading = ref(false)
const search = ref('')
const query = ref('')
const selectedPatientId = ref<number | null>(null)
const selectedPrescriptionId = ref('')
const notes = ref('')
const lines = ref<DispenseLine[]>([])
const dispensations = ref<DispensationRecord[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const prescriptionRows = ref<PrescriptionRecord[]>([])
const prescriptionMeta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const prescriptionsLoading = ref(false)
const medicationStocks = ref<PharmacyStockRecord[]>([])
const consumableStocks = ref<ConsumableStockRecord[]>([])
const prescriptions = ref<PrescriptionRecord[]>([])

const { searchPatients, searching, searchResults } = usePatients()
const { fetchPatientContext, patientContext, loadingContext, createVisit } = useVisits()

const activeVisit = computed(() => patientContext.value?.active_visit ?? null)
const selectedPatient = computed(() => patientContext.value?.patient ?? null)
const selectedPrescription = computed(() => prescriptions.value.find((item) => item.id === Number(selectedPrescriptionId.value)) ?? null)
const medicationLines = computed(() => lines.value.filter((line) => line.type === 'medication' && line.stock_id && Number(line.quantity) > 0))
const consumableLines = computed(() => lines.value.filter((line) => line.type === 'consumable' && line.stock_id && Number(line.quantity) > 0))
const totalAmount = computed(() => lines.value.reduce((total, line) => total + lineAmount(line), 0))
const pageMedicationCount = computed(() => dispensations.value.reduce((total, dispensation) => total + (dispensation.items?.reduce((sum, item) => sum + Number(item.quantity_dispensed || 0), 0) ?? 0), 0))
const pageDirectCount = computed(() => dispensations.value.filter((dispensation) => !dispensation.prescription_id).length)
const pendingPrescriptionCount = computed(() => prescriptionRows.value.filter((prescription) => canDispensePrescription(prescription)).length)

let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(query, (value) => {
    if (searchTimer) clearTimeout(searchTimer)
    if (value.trim().length < 2) {
        searchResults.value = []
        return
    }
    searchTimer = setTimeout(() => searchPatients(value), 400)
})

watch(selectedPrescriptionId, () => {
    if (selectedPrescriptionId.value === DIRECT_DISPENSATION) {
        lines.value = lines.value.length ? lines.value.map((line) => ({ ...line, prescription_item_id: null })) : [newLine('medication')]
        return
    }
    if (!selectedPrescription.value) return
    const prescriptionLines = (selectedPrescription.value.items ?? [])
        .filter((item) => isPrescriptionItemPaid(item) && remainingQuantity(selectedPrescription.value!, item.id, item.quantity) > 0)
        .map((item) => ({
        type: 'medication' as const,
        stock_id: findMedicationStockId(item.medication_id),
        quantity: String(Math.min(remainingQuantity(selectedPrescription.value!, item.id, item.quantity), availableQuantity(item.medication_id)) || remainingQuantity(selectedPrescription.value!, item.id, item.quantity)),
        prescription_item_id: item.id,
    }))
    lines.value = prescriptionLines.length ? prescriptionLines : [newLine('medication')]
})

function medicationLabel(medication: any) {
    if (!medication) return 'Médicament'
    return [medication.brand?.name, medication.dci?.name, medication.dose].filter(Boolean).join(' ') || medication.code
}

function consumableLabel(stock: ConsumableStockRecord) {
    return stock.consumable ? `${stock.consumable.name} (${stock.consumable.code})` : 'Consommable'
}

function patientName(dispensation: DispensationRecord) {
    return dispensation.visit?.patient?.full_name ?? dispensation.prescription?.visit?.patient?.full_name ?? '-'
}

function prescriptionPatientName(prescription: PrescriptionRecord) {
    return prescription.visit?.patient?.full_name ?? '-'
}

function prescriptionLineLabel(item: NonNullable<PrescriptionRecord['items']>[number]) {
    return item.medication_name || medicationLabel(item.medication)
}

function newLine(type: LineType): DispenseLine {
    return { type, stock_id: '', quantity: '1', prescription_item_id: null }
}

function lineStock(line: DispenseLine) {
    const stocks = line.type === 'medication' ? medicationStocks.value : consumableStocks.value
    return stocks.find((stock) => stock.id === Number(line.stock_id))
}

function lineAmount(line: DispenseLine) {
    return Number(lineStock(line)?.unit_price ?? 0) * Number(line.quantity || 0)
}

function findMedicationStockId(medicationId: number | null) {
    if (!medicationId) return ''
    return String(medicationStocks.value.find((stock) => stock.medication_id === medicationId)?.id ?? '')
}

function dispensedQuantity(prescription: PrescriptionRecord, prescriptionItemId: number) {
    return (prescription.dispensations ?? []).reduce((total, dispensation) => {
        return total + (dispensation.items ?? []).filter((item) => item.prescription_item_id === prescriptionItemId).reduce((sum, item) => sum + Number(item.quantity_dispensed || 0), 0)
    }, 0)
}

function remainingQuantity(prescription: PrescriptionRecord, prescriptionItemId: number, prescribedQuantity: number) {
    return Math.max(0, Number(prescribedQuantity || 0) - dispensedQuantity(prescription, prescriptionItemId))
}

function availableQuantity(medicationId: number | null) {
    if (!medicationId) return 0
    return medicationStocks.value
        .filter((stock) => stock.medication_id === medicationId)
        .reduce((total, stock) => total + Number(stock.quantity_on_hand || 0), 0)
}

function prescriptionRemainingQuantity(prescription: PrescriptionRecord) {
    return (prescription.items ?? []).reduce((total, item) => total + remainingQuantity(prescription, item.id, item.quantity), 0)
}

function prescriptionAvailableQuantity(prescription: PrescriptionRecord) {
    return (prescription.items ?? []).reduce((total, item) => total + Math.min(remainingQuantity(prescription, item.id, item.quantity), availableQuantity(item.medication_id)), 0)
}

function canDispensePrescription(prescription: PrescriptionRecord) {
    return prescriptionAvailableQuantity(prescription) > 0 && (prescription.items ?? []).some((item) => isPrescriptionItemPaid(item))
}

function isPrescriptionItemPaid(item: NonNullable<PrescriptionRecord['items']>[number]) {
    return item.order_item?.billing_status === 'paid' || item.order_item?.billing_status === 'exempted'
}

function availabilityLabel(prescription: PrescriptionRecord) {
    if ((prescription.items ?? []).some((item) => !item.medication_id && item.medication_name)) return 'Hors centre'
    const remaining = prescriptionRemainingQuantity(prescription)
    const available = prescriptionAvailableQuantity(prescription)
    if (remaining <= 0) return 'Déjà délivrée'
    if (available <= 0) return 'Stock indisponible'
    if (!(prescription.items ?? []).some((item) => isPrescriptionItemPaid(item))) return 'À payer'
    if (available < remaining) return `Partiel (${available}/${remaining})`
    return `Disponible (${available}/${remaining})`
}

function availabilityVariant(prescription: PrescriptionRecord): 'default' | 'outline' | 'destructive' {
    const remaining = prescriptionRemainingQuantity(prescription)
    const available = prescriptionAvailableQuantity(prescription)
    if (remaining <= 0) return 'outline'
    if (available <= 0) return 'destructive'
    if (!(prescription.items ?? []).some((item) => isPrescriptionItemPaid(item))) return 'outline'
    return 'default'
}

function resetDialog() {
    query.value = ''
    selectedPatientId.value = null
    selectedPrescriptionId.value = DIRECT_DISPENSATION
    notes.value = ''
    lines.value = [newLine('medication')]
    prescriptions.value = []
    patientContext.value = null
    searchResults.value = []
}

async function openDialog() {
    resetDialog()
    open.value = true
    await Promise.all([fetchStocks(), fetchConsumableStocks()])
}

async function openPrescriptionDispensation(prescription: PrescriptionRecord) {
    await fetchStocks()
    resetDialog()
    selectedPatientId.value = prescription.visit?.patient?.id ?? null
    patientContext.value = {
        patient: prescription.visit?.patient ?? { id: 0, full_name: 'Patient' },
        active_visit: { id: prescription.visit_id },
    } as any
    prescriptions.value = [prescription]
    selectedPrescriptionId.value = String(prescription.id)
    notes.value = ''
    open.value = true
}

async function selectPatient(patientId: number) {
    selectedPatientId.value = patientId
    try {
        await fetchPatientContext(patientId)
        const currentVisitId = activeVisit.value?.id
        if (currentVisitId) {
            const response = await PharmacyService.getPrescriptions({ per_page: 30, visit_id: currentVisitId })
            prescriptions.value = response.data
            selectedPrescriptionId.value = response.data[0]?.id ? String(response.data[0].id) : DIRECT_DISPENSATION
        } else {
            prescriptions.value = []
            selectedPrescriptionId.value = DIRECT_DISPENSATION
        }
    } catch {
        toast.error('Impossible de charger le contexte du patient.')
    }
}

function backToSearch() {
    selectedPatientId.value = null
    selectedPrescriptionId.value = DIRECT_DISPENSATION
    prescriptions.value = []
    patientContext.value = null
}

function addLine(type: LineType = 'medication') {
    lines.value.push(newLine(type))
}

function removeLine(index: number) {
    lines.value.splice(index, 1)
    if (!lines.value.length) lines.value.push(newLine('medication'))
}

async function fetchDispensations(page = 1, perPage = meta.value.per_page) {
    loading.value = true
    try {
        const response = await PharmacyService.getDispensations({
            page,
            per_page: perPage,
            search: search.value.trim() || undefined,
        })
        dispensations.value = response.data
        meta.value = response.meta
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de charger les délivrances.')
    } finally {
        loading.value = false
    }
}

async function fetchPrescriptionRows(page = 1, perPage = prescriptionMeta.value.per_page) {
    prescriptionsLoading.value = true
    try {
        const response = await PharmacyService.getPrescriptions({
            page,
            per_page: perPage,
            search: search.value.trim() || undefined,
        })
        prescriptionRows.value = response.data
        prescriptionMeta.value = response.meta
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de charger les prescriptions.')
    } finally {
        prescriptionsLoading.value = false
    }
}

function submitSearch() { fetchDispensations(1); fetchPrescriptionRows(1) }
function clearSearch() { search.value = ''; fetchDispensations(1); fetchPrescriptionRows(1) }

async function fetchStocks() {
    const response = await PharmacyService.getStocks({ per_page: 100 })
    medicationStocks.value = response.data.filter((stock) => Number(stock.quantity_on_hand) > 0)
}

async function fetchConsumableStocks() {
    const response = await ConsumablesService.getStocks({ per_page: 100 })
    consumableStocks.value = response.data.filter((stock) => Number(stock.quantity_on_hand) > 0)
}

async function ensureVisit() {
    if (activeVisit.value) return activeVisit.value.id
    if (!selectedPatientId.value) return null
    const visit = await createVisit({ patient_id: selectedPatientId.value, notes: 'Visite ouverte depuis la dispensation pharmacie.' })
    await fetchPatientContext(selectedPatientId.value)
    return visit.id
}

async function submit() {
    const currentVisitId = await ensureVisit()
    if (!currentVisitId) {
        toast.error('Sélectionnez un patient avant de dispenser.')
        return
    }
    if (selectedPrescriptionId.value === DIRECT_DISPENSATION) {
        toast.error('La délivrance doit être liée à une prescription déjà facturée et payée.')
        return
    }
    if (!medicationLines.value.length && !consumableLines.value.length) {
        toast.error('Ajoutez au moins un médicament ou un consommable.')
        return
    }

    submitting.value = true
    try {
        if (medicationLines.value.length) {
            await PharmacyService.createDispensation({
                visit_id: currentVisitId,
                prescription_id: selectedPrescriptionId.value !== DIRECT_DISPENSATION ? Number(selectedPrescriptionId.value) : null,
                notes: notes.value || null,
                items: medicationLines.value.map((line) => ({
                    prescription_item_id: line.prescription_item_id,
                    pharmacy_stock_id: Number(line.stock_id),
                    quantity_dispensed: Number(line.quantity || 1),
                })),
            })
        }
        if (consumableLines.value.length) {
            await ConsumablesService.issue({
                visit_id: currentVisitId,
                notes: notes.value || null,
                items: consumableLines.value.map((line) => ({ consumable_stock_id: Number(line.stock_id), quantity: Number(line.quantity || 1) })),
            })
        }
        toast.success('Dispensation enregistrée, stock déduit et facturation générée.')
        open.value = false
        await Promise.all([fetchDispensations(meta.value.current_page), fetchPrescriptionRows(prescriptionMeta.value.current_page), fetchStocks(), fetchConsumableStocks()])
    } catch (error: any) {
        toast.error(error?.message ?? 'Erreur lors de la dispensation.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    await Promise.all([fetchStocks(), fetchConsumableStocks()])
    await Promise.all([fetchDispensations(), fetchPrescriptionRows()])
})
</script>

<template>
    <AdminWrapper title="Pharmacie - Dispensations">
        <template #actions>
            <AdminListToolbar v-model:search="search" placeholder="Patient, référence, prescription..." @search="submitSearch" @clear="clearSearch">
                <Button variant="outline" @click="fetchDispensations(meta.current_page)">Actualiser</Button>
                <Button class="gap-2" @click="openDialog"><Plus class="w-4 h-4" /> Nouvelle dispensation</Button>
            </AdminListToolbar>
        </template>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4">
                <PillBottle class="w-4 h-4 text-slate-500 mb-2" /><p class="text-2xl font-bold">{{ meta.total }}</p><p class="text-xs text-muted-foreground">Délivrances</p>
            </div>
            <div class="rounded-2xl border bg-card p-4">
                <FileText class="w-4 h-4 text-blue-600 mb-2" /><p class="text-2xl font-bold text-blue-600">{{ prescriptionMeta.total }}</p><p class="text-xs text-muted-foreground">Prescriptions</p>
            </div>
            <div class="rounded-2xl border bg-card p-4">
                <PillBottle class="w-4 h-4 text-emerald-600 mb-2" /><p class="text-2xl font-bold text-emerald-600">{{ pendingPrescriptionCount }}</p><p class="text-xs text-muted-foreground">Disponibles / page</p>
            </div>
            <div class="rounded-2xl border bg-card p-4">
                <PillBottle class="w-4 h-4 text-amber-600 mb-2" /><p class="text-2xl font-bold text-amber-600">{{ pageMedicationCount }}</p><p class="text-xs text-muted-foreground">Qtés sorties / page</p>
            </div>
        </div>

        <section class="space-y-3 mb-6">
            <div>
                <h2 class="text-sm font-semibold">Prescriptions à dispenser</h2>
                <p class="text-xs text-muted-foreground">Les lignes disponibles peuvent être délivrées depuis l’action du tableau.</p>
            </div>
            <div class="rounded-2xl border overflow-hidden shadow-sm">
                <Table>
                    <TableHeader>
                        <TableRow class="bg-muted/20"><TableHead>Prescription</TableHead><TableHead>Patient</TableHead><TableHead>Médicaments prescrits</TableHead><TableHead>Disponibilité</TableHead><TableHead>Prescripteur</TableHead><TableHead>Actions</TableHead></TableRow>
                    </TableHeader>
                    <TableBody>
                        <template v-if="prescriptionsLoading">
                            <TableRow v-for="item in 4" :key="item" class="animate-pulse"><TableCell v-for="column in 6" :key="column"><div class="h-4 rounded bg-muted" /></TableCell></TableRow>
                        </template>
                        <template v-else>
                            <TableRow v-for="prescription in prescriptionRows" :key="prescription.id" class="hover:bg-muted/10">
                                <TableCell><p class="font-semibold text-sm">#{{ prescription.id }}</p><p class="text-xs text-muted-foreground">Visite #{{ prescription.visit_id }}</p></TableCell>
                                <TableCell>{{ prescriptionPatientName(prescription) }}</TableCell>
                                <TableCell class="text-sm">
                                    <div class="flex flex-wrap gap-1">
                                        <Badge v-for="item in prescription.items" :key="item.id" variant="outline" class="mb-1">
                                            {{ prescriptionLineLabel(item) }} · reste {{ remainingQuantity(prescription, item.id, item.quantity) }} / stock {{ availableQuantity(item.medication_id) }}
                                        </Badge>
                                    </div>
                                </TableCell>
                                <TableCell><Badge :variant="availabilityVariant(prescription)">{{ availabilityLabel(prescription) }}</Badge></TableCell>
                                <TableCell>{{ prescription.prescriber?.full_name ?? '-' }}</TableCell>
                                <TableCell><Button size="sm" :disabled="!canDispensePrescription(prescription)" @click="openPrescriptionDispensation(prescription)">Dispenser</Button></TableCell>
                            </TableRow>
                            <TableRow v-if="!prescriptionRows.length"><TableCell colspan="6" class="py-8 text-center text-muted-foreground"><Search class="mx-auto mb-2 w-5 h-5 opacity-40" />Aucune prescription trouvée.</TableCell></TableRow>
                        </template>
                    </TableBody>
                </Table>
            </div>
            <AdminServerPagination :total="prescriptionMeta.total" :current-page="prescriptionMeta.current_page" :last-page="prescriptionMeta.last_page" :per-page="prescriptionMeta.per_page" @page-change="(page) => fetchPrescriptionRows(page)" @per-page-change="(perPage) => fetchPrescriptionRows(1, perPage)" />
        </section>

        <section class="space-y-3">
            <div>
                <h2 class="text-sm font-semibold">Délivrances effectuées</h2>
                <p class="text-xs text-muted-foreground">Historique des sorties de médicaments déjà facturées.</p>
            </div>
        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20"><TableHead>Délivrance</TableHead><TableHead>Patient</TableHead><TableHead>Origine</TableHead><TableHead>Dispensé par</TableHead><TableHead>Médicament(s)</TableHead><TableHead>Date</TableHead></TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="item in 6" :key="item" class="animate-pulse"><TableCell v-for="column in 6" :key="column"><div class="h-4 rounded bg-muted" /></TableCell></TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="dispensation in dispensations" :key="dispensation.id" class="hover:bg-muted/10">
                            <TableCell><p class="font-semibold text-sm">#{{ dispensation.id }}</p><p class="text-xs text-muted-foreground">Visite #{{ dispensation.visit_id }}</p></TableCell>
                            <TableCell>{{ patientName(dispensation) }}</TableCell>
                            <TableCell><Badge :variant="dispensation.prescription_id ? 'outline' : 'default'">{{ dispensation.prescription_id ? `Prescription #${dispensation.prescription_id}` : 'Directe' }}</Badge></TableCell>
                            <TableCell>{{ dispensation.dispenser?.full_name ?? '-' }}</TableCell>
                            <TableCell class="text-sm"><Badge v-for="item in dispensation.items" :key="item.id" variant="outline" class="mr-1 mb-1">{{ medicationLabel(item.pharmacy_stock?.medication) }} × {{ item.quantity_dispensed }}</Badge></TableCell>
                            <TableCell class="text-xs text-muted-foreground">{{ dispensation.dispensed_at ? new Date(dispensation.dispensed_at).toLocaleString() : '-' }}</TableCell>
                        </TableRow>
                        <TableRow v-if="!dispensations.length"><TableCell colspan="6" class="py-8 text-center text-muted-foreground"><Search class="mx-auto mb-2 w-5 h-5 opacity-40" />Aucune délivrance trouvée.</TableCell></TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page" :per-page="meta.per_page" @page-change="(page) => fetchDispensations(page)" @per-page-change="(perPage) => fetchDispensations(1, perPage)" />
        </section>

        <Dialog v-model:open="open">
            <DialogContent class="sm:max-w-4xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Nouvelle dispensation</DialogTitle>
                    <DialogDescription>Choisissez d’abord le patient. S’il a une visite active et une prescription, elle est proposée directement.</DialogDescription>
                </DialogHeader>

                <div v-if="!selectedPatientId" class="space-y-3">
                    <Field><FieldLabel>Rechercher un patient</FieldLabel><Input v-model="query" placeholder="Nom, prénom, référence..." /></Field>
                    <div class="max-h-64 overflow-y-auto rounded-lg border divide-y">
                        <p v-if="searching" class="p-3 text-sm text-muted-foreground">Recherche...</p>
                        <button v-for="patient in searchResults" :key="patient.id" type="button" class="w-full flex items-center gap-3 p-3 text-left hover:bg-muted/40" @click="selectPatient(patient.id)">
                            <div class="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center shrink-0"><UserRound class="w-4 h-4" /></div>
                            <div class="min-w-0"><p class="text-sm font-medium truncate">{{ patient.full_name }}</p><p class="text-xs text-muted-foreground">{{ patient.reference }}</p></div>
                        </button>
                        <p v-if="!searching && query.trim() && !searchResults.length" class="p-3 text-sm text-muted-foreground flex items-center gap-2"><Search class="w-4 h-4 opacity-50" /> Aucun patient trouvé.</p>
                    </div>
                </div>

                <div v-else class="space-y-5">
                    <div class="flex items-center justify-between rounded-lg bg-muted/40 p-3">
                        <div><p class="text-sm font-medium">{{ selectedPatient?.full_name }}</p><p class="text-xs text-muted-foreground">{{ selectedPatient?.reference }}</p></div>
                        <Button variant="ghost" size="sm" @click="backToSearch">Changer</Button>
                    </div>

                    <p v-if="loadingContext" class="text-sm text-muted-foreground">Vérification de la visite active...</p>
                    <p v-else-if="activeVisit" class="text-sm text-emerald-600">Visite en cours (#{{ activeVisit.id }}) : la dispensation sera rattachée à cette visite.</p>
                    <p v-else class="text-sm text-amber-600">Aucune visite active : une visite sera ouverte automatiquement pour facturer la sortie.</p>

                    <Field>
                        <FieldLabel>Prescription</FieldLabel>
                        <Select v-model="selectedPrescriptionId">
                            <SelectTrigger><SelectValue placeholder="Choisir une prescription payée" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="DIRECT_DISPENSATION">Aucune prescription payée sélectionnée</SelectItem>
                                <SelectItem v-for="prescription in prescriptions" :key="prescription.id" :value="String(prescription.id)">Prescription #{{ prescription.id }} — {{ prescription.items?.length ?? 0 }} ligne(s)</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium">Produits à sortir</p>
                            <div class="flex gap-2"><Button variant="outline" size="sm" @click="addLine('medication')">Médicament</Button><Button variant="outline" size="sm" @click="addLine('consumable')">Consommable</Button></div>
                        </div>
                        <div v-for="(line, index) in lines" :key="index" class="grid grid-cols-1 md:grid-cols-[140px_1fr_110px_44px] gap-3 rounded-lg border p-3">
                            <Field>
                                <FieldLabel>Type</FieldLabel>
                                <Select v-model="line.type"><SelectTrigger><SelectValue /></SelectTrigger><SelectContent><SelectItem value="medication">Médicament</SelectItem><SelectItem value="consumable">Consommable</SelectItem></SelectContent></Select>
                            </Field>
                            <Field>
                                <FieldLabel>Stock</FieldLabel>
                                <Select v-model="line.stock_id">
                                    <SelectTrigger><SelectValue placeholder="Choisir le stock" /></SelectTrigger>
                                    <SelectContent>
                                        <template v-if="line.type === 'medication'">
                                            <SelectItem v-for="stock in medicationStocks" :key="stock.id" :value="String(stock.id)">{{ medicationLabel(stock.medication) }} — {{ stock.quantity_on_hand }} dispo — {{ stock.unit_price }}</SelectItem>
                                        </template>
                                        <template v-else>
                                            <SelectItem v-for="stock in consumableStocks" :key="stock.id" :value="String(stock.id)">{{ consumableLabel(stock) }} — {{ stock.quantity_on_hand }} dispo — {{ stock.unit_price }}</SelectItem>
                                        </template>
                                    </SelectContent>
                                </Select>
                            </Field>
                            <Field><FieldLabel>Quantité</FieldLabel><Input v-model="line.quantity" type="number" min="1" /></Field>
                            <Button variant="ghost" size="icon" class="self-end" @click="removeLine(index)"><Trash2 class="w-4 h-4" /></Button>
                            <p v-if="lineStock(line)" class="md:col-span-4 text-xs text-muted-foreground">Sous-total : {{ lineAmount(line).toFixed(2) }}</p>
                        </div>
                    </div>

                    <Field><FieldLabel>Notes</FieldLabel><Textarea v-model="notes" rows="3" /></Field>
                    <p class="text-sm font-semibold text-right">Total à facturer : {{ totalAmount.toFixed(2) }}</p>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="open = false">Annuler</Button>
                    <Button :disabled="submitting || !selectedPatientId || selectedPrescriptionId === DIRECT_DISPENSATION || (!medicationLines.length && !consumableLines.length)" @click="submit">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>

