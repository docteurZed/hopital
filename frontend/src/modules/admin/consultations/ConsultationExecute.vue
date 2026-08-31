<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, CustomSelect, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Popover, PopoverTrigger, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Switch, Tabs, TabsContent, TabsList, TabsTrigger, Textarea } from '@/components'
import { AdminWrapper } from '../components'
import { ConsultationService, MedicationsService, OrdersService, PatientDossierService, PatientMedicalInfoService, PharmacyService } from '@/services'
import { useConstantes, useMedicalInfos, useOrders, usePrestationUnits } from '@/composables'
import { Activity, ArrowLeft, Check, ClipboardPlus, FlaskConical, HeartPulse, NotebookPen, Pill, Plus, Save, ScanLine, Stethoscope, Trash2, UserRound } from 'lucide-vue-next'
import { formatDate } from '@/lib/utils'
import { toast } from 'vue-sonner'
import type { Order, OrderItem } from '@/types'

const route = useRoute()
const router = useRouter()
const orderItemId = computed(() => Number(route.params.orderItemId))
const { activeConstantes, fetchActiveConstantes } = useConstantes()
const { activeMedicalInfos, fetchActiveMedicalInfos } = useMedicalInfos()
const { prestationUnits, fetchPrestationUnits } = usePrestationUnits()
const { createOrder } = useOrders()

const loading = ref(true)
const saving = ref(false)
const entry = ref<any>(null)
const medicalInfoValues = ref<Record<number, { value: any; comment: string }>>({})
const constantes = ref<Array<{ constante_id: string; value: string; comment: string }>>([])
const newConstante = ref({ constante_id: '', value: '', comment: '' })
const constanteDialogOpen = ref(false)
const medicalInfoDialogOpen = ref(false)
const newMedicalInfo = ref({ medical_info_id: '', value: '', comment: '' })
const prescriptionDialogOpen = ref(false)
const prescriptionTab = ref<'medication' | 'exam'>('medication')
const medications = ref<any[]>([])
const medicationSearch = ref('')
const medicationSearchLoading = ref(false)
const medicationPage = ref(1)
const medicationLastPage = ref(1)
let medicationSearchTimer: ReturnType<typeof setTimeout> | null = null
let medicationSearchController: AbortController | null = null
const prescriptionLoading = ref(false)
const medicationSource = ref<'catalog' | 'external'>('catalog')
const medicationPrescription = ref({ medication_id: '', medication_name: '', quantity: '1', dosage: '', frequency: '', duration: '', instructions: '' })
const diagnosticPrestationUnitId = ref('')
const prescriptions = ref<any[]>([])
const diagnosticOrders = ref<Order[]>([])
const laboratoryResults = ref<any[]>([])
const imagingReports = ref<any[]>([])
const form = ref({
    chief_complaint: '',
    history: '',
    physical_exam: '',
    diagnostic: '',
    treatment_plan: '',
})

const patient = computed(() => entry.value?.order?.visit?.patient)
const consultation = computed(() => entry.value?.consultation)
const patientInitials = computed(() => patient.value?.full_name
    ?.split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((part: string) => part[0])
    .join('')
    .toUpperCase() ?? '—')
const selectedMedicalInfo = computed(() => activeMedicalInfos.value.find(
    (item) => item.id === Number(newMedicalInfo.value.medical_info_id),
))
const recordedMedicalInfos = computed(() => Object.entries(medicalInfoValues.value).map(([id, value]) => ({
    id: Number(id),
    label: activeMedicalInfos.value.find((item) => item.id === Number(id))?.label ?? 'Information médicale',
    ...value,
})))
const diagnosticPrestationUnits = computed(() => prestationUnits.value.filter((item) =>
    ['laboratory', 'imaging'].includes(item.prestation?.module_type ?? '')
        || ['laboratoire', 'imagerie'].includes(item.prestation?.type ?? ''),
))
const consultationPrescriptions = computed(() => prescriptions.value.filter(
    (prescription) => prescription.order_id === entry.value?.order?.id,
))
const diagnosticOrderItems = computed(() => diagnosticOrders.value.flatMap((order) => (order.items ?? []).filter((item) => {
    if (!String(order.notes ?? '').includes(`Demande issue de la consultation #${orderItemId.value}`)) return false
    const moduleType = item.prestation_unit?.prestation?.module_type
    return moduleType === 'laboratory' || moduleType === 'imaging'
})))
const laboratoryResultByOrderItem = computed(() => new Map(laboratoryResults.value.map((result) => [result.order_item_id, result])))
const imagingReportByOrderItem = computed(() => new Map(imagingReports.value.map((report) => [report.order_item_id, report])))
const isConsultationLocked = computed(() => ['completed', 'cancelled'].includes(entry.value?.workflow_status ?? ''))
const consultationStatusLabel = computed(() => {
    if (entry.value?.workflow_status === 'completed') return 'Clôturée'
    if (entry.value?.workflow_status === 'cancelled') return 'Annulée'
    return entry.value?.workflow_status === 'in_progress' ? 'En cours' : 'Prête'
})
const constanteOptions = computed(() => activeConstantes.value.map((constant) => ({
    value: String(constant.id),
    label: `${constant.name}${constant.unit ? ` (${constant.unit})` : ''}`,
})))
const medicalInfoOptions = computed(() => activeMedicalInfos.value.map((info) => ({
    value: String(info.id),
    label: info.label,
})))

function selectedOptionLabel(options: { value: string; label: string }[], value: string, placeholder: string) {
    return options.find((option) => option.value === value)?.label ?? placeholder
}

function notifyLockedConsultation() {
    toast.error('Cette consultation est clôturée et ne peut plus être modifiée.')
}

function loadForm(item: any) {
    entry.value = item
    const document = item.consultation ?? {}
    form.value = {
        chief_complaint: document.chief_complaint ?? '',
        history: document.history ?? '',
        physical_exam: document.physical_exam ?? '',
        diagnostic: document.diagnostic ?? '',
        treatment_plan: document.treatment_plan ?? '',
    }
    constantes.value = (document.constantes ?? []).map((item: any) => ({
        constante_id: String(item.constante_id),
        value: item.value ?? '',
        comment: item.comment ?? '',
    }))
}

// Les informations medicales sont rattachees au patient, pas a cette consultation.
async function loadPatientMedicalInfos() {
    const patientId = entry.value?.order?.visit?.patient?.id
    if (!patientId) { medicalInfoValues.value = {}; return }
    try {
        const values = await PatientMedicalInfoService.getValues(patientId)
        medicalInfoValues.value = Object.fromEntries(values.map((item) => [
            item.medical_info_id,
            { value: item.value ?? '', comment: item.comment ?? '' },
        ]))
    } catch {
        toast.error('Impossible de charger les informations médicales du patient.')
    }
}

async function loadConsultation() {
    loading.value = true
    try {
        let item = await ConsultationService.getByOrderItem(orderItemId.value)
        if (item.workflow_status === 'ready') {
            await ConsultationService.start(orderItemId.value)
            item = await ConsultationService.getByOrderItem(orderItemId.value)
        }
        loadForm(item)
        await loadPatientMedicalInfos()
    } catch {
        toast.error('Impossible de charger la consultation.')
        router.push({ name: 'admin.clinical.consultations.queue' })
    } finally {
        loading.value = false
    }
}

function openConstanteDialog() {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    newConstante.value = { constante_id: '', value: '', comment: '' }
    constanteDialogOpen.value = true
}

function addConstante() {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    if (!newConstante.value.constante_id || !newConstante.value.value) {
        toast.error('Choisissez une constante et saisissez sa valeur.')
        return
    }
    constantes.value.push({ ...newConstante.value })
    constanteDialogOpen.value = false
}

function removeConstante(index: number) {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    constantes.value.splice(index, 1)
}

function openMedicalInfoDialog() {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    newMedicalInfo.value = { medical_info_id: '', value: '', comment: '' }
    medicalInfoDialogOpen.value = true
}

async function addMedicalInfo() {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    const patientId = entry.value?.order?.visit?.patient?.id
    if (!newMedicalInfo.value.medical_info_id || newMedicalInfo.value.value === '' || !patientId) {
        toast.error('Choisissez une information médicale et saisissez sa valeur.')
        return
    }

    const medicalInfoId = Number(newMedicalInfo.value.medical_info_id)
    const value = selectedMedicalInfo.value?.type === 'boolean'
        ? newMedicalInfo.value.value === 'true'
        : newMedicalInfo.value.value

    try {
        await PatientMedicalInfoService.saveValue(patientId, medicalInfoId, { value, comment: newMedicalInfo.value.comment || null })
        medicalInfoValues.value[medicalInfoId] = { value, comment: newMedicalInfo.value.comment }
        medicalInfoDialogOpen.value = false
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible d’enregistrer cette information médicale.')
    }
}

async function removeMedicalInfo(id: number) {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    const patientId = entry.value?.order?.visit?.patient?.id
    if (!patientId) return
    try {
        await PatientMedicalInfoService.deleteValue(patientId, id)
        delete medicalInfoValues.value[id]
    } catch {
        toast.error('Impossible de retirer cette information médicale.')
    }
}

function medicationPrice(medication: any): number | null {
    const prices = medication.packagings?.flatMap((packaging: any) => packaging.prices ?? []) ?? []
    const price = prices.find((item: any) => item.insurance_id === null) ?? prices[0]
    return price ? Number(price.price) : null
}

function medicationName(medication: any): string {
    return [medication.brand?.name, medication.dci?.name, medication.dose].filter(Boolean).join(' ') || medication.code
}

async function searchMedications(page = 1, append = false) {
    medicationSearchController?.abort()
    medicationSearchController = new AbortController()
    medicationSearchLoading.value = true

    try {
        const response = await MedicationsService.searchActiveMedications(
            medicationSearch.value.trim(),
            page,
            20,
            medicationSearchController.signal,
        )
        medications.value = append ? [...medications.value, ...response.data] : response.data
        medicationPage.value = response.meta.current_page
        medicationLastPage.value = response.meta.last_page
    } catch (error: any) {
        if (error?.code !== 'ERR_CANCELED') {
            toast.error('Impossible de charger les médicaments.')
        }
    } finally {
        medicationSearchLoading.value = false
    }
}

function loadMoreMedications() {
    if (medicationPage.value < medicationLastPage.value) {
        searchMedications(medicationPage.value + 1, true)
    }
}

function openPrescriptionDialog() {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    medicationSource.value = 'catalog'
    medicationPrescription.value = { medication_id: '', medication_name: '', quantity: '1', dosage: '', frequency: '', duration: '', instructions: '' }
    diagnosticPrestationUnitId.value = ''
    medicationSearch.value = ''
    prescriptionTab.value = 'medication'
    prescriptionDialogOpen.value = true
    searchMedications()
}

async function createMedicationPrescription() {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    const usesCatalog = medicationSource.value === 'catalog'
    if (!entry.value?.order?.visit?.id || (usesCatalog && !medicationPrescription.value.medication_id) || (!usesCatalog && !medicationPrescription.value.medication_name.trim())) {
        toast.error(usesCatalog ? 'Sélectionnez un médicament.' : 'Saisissez le médicament à prescrire.')
        return
    }
    prescriptionLoading.value = true
    try {
        await PharmacyService.createPrescription({
            visit_id: entry.value.order.visit.id,
            order_id: entry.value.order.id,
            items: [{
                medication_id: usesCatalog ? Number(medicationPrescription.value.medication_id) : null,
                medication_name: usesCatalog ? null : medicationPrescription.value.medication_name.trim(),
                quantity: Number(medicationPrescription.value.quantity),
                dosage: medicationPrescription.value.dosage || null,
                frequency: medicationPrescription.value.frequency || null,
                duration: medicationPrescription.value.duration || null,
                instructions: medicationPrescription.value.instructions || null,
            }],
        })
        prescriptionDialogOpen.value = false
        await loadRelatedClinicalDocuments()
        toast.success('Médicament prescrit.')
    } catch {
        toast.error('Impossible d’enregistrer la prescription.')
    } finally {
        prescriptionLoading.value = false
    }
}

async function createDiagnosticOrder() {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    const prestationUnit = diagnosticPrestationUnits.value.find((item) => item.id === Number(diagnosticPrestationUnitId.value))
    if (!entry.value?.order?.visit?.id || !prestationUnit) {
        toast.error('Sélectionnez une prestation de biologie ou d’imagerie.')
        return
    }
    const orderType = prestationUnit.prestation?.module_type === 'imaging' || prestationUnit.prestation?.type === 'imagerie'
        ? 'IMAGING'
        : 'LAB'
    prescriptionLoading.value = true
    try {
        await createOrder({
            visit_id: entry.value.order.visit.id,
            unit_id: prestationUnit.unit?.id ?? entry.value.order.unit?.id ?? null,
            type: orderType,
            notes: `Demande issue de la consultation #${orderItemId.value}`,
            items: [{ prestation_unit_id: prestationUnit.id }],
        })
        prescriptionDialogOpen.value = false
        await loadRelatedClinicalDocuments()
        toast.success('Demande d’examen créée.')
    } catch {
        toast.error('Impossible de créer la demande d’examen.')
    } finally {
        prescriptionLoading.value = false
    }
}

async function loadRelatedClinicalDocuments() {
    const visitId = entry.value?.order?.visit?.id
    const patientId = entry.value?.order?.visit?.patient?.id
    if (!visitId || !patientId) return
    const [prescriptionResponse, ordersResponse, laboratoryResponse, imagingResponse] = await Promise.all([
        PharmacyService.getPrescriptions({ visit_id: visitId, page: 1, per_page: 100 }),
        OrdersService.getAll({ visit_id: visitId, page: 1, per_page: 100 }),
        PatientDossierService.getLaboratoryResults(patientId, { page: 1, per_page: 100 }),
        PatientDossierService.getImagingReports(patientId, { page: 1, per_page: 100 }),
    ])
    prescriptions.value = prescriptionResponse.data
    diagnosticOrders.value = ordersResponse.data
    laboratoryResults.value = laboratoryResponse.data
    imagingReports.value = imagingResponse.data
}

function diagnosticItemModule(item: OrderItem) {
    return item.prestation_unit?.prestation?.module_type
}

function diagnosticItemLabel(item: OrderItem) {
    return item.prestation_unit?.prestation?.name ?? 'Examen complémentaire'
}

function diagnosticItemResult(item: OrderItem) {
    return diagnosticItemModule(item) === 'laboratory'
        ? laboratoryResultByOrderItem.value.get(item.id)
        : imagingReportByOrderItem.value.get(item.id)
}

function diagnosticStatusLabel(item: OrderItem) {
    const result = diagnosticItemResult(item)
    if (diagnosticItemModule(item) === 'laboratory') {
        if (result?.validated_at) return 'Résultat validé'
        if (result) return 'Résultat saisi'
        if (item.workflow_status === 'in_progress') return 'Prélevé / en analyse'
        return 'Demandé'
    }
    if (result?.validated_at) return 'Compte-rendu validé'
    if (result) return 'Compte-rendu saisi'
    if (item.workflow_status === 'in_progress') return 'Examen réalisé'
    return 'Demandé'
}

function openDiagnosticItem(item: OrderItem) {
    const moduleType = diagnosticItemModule(item)
    const result = diagnosticItemResult(item)
    if (moduleType === 'laboratory') {
        router.push({ name: result ? 'admin.laboratory.results.view' : item.workflow_status === 'ready' ? 'admin.laboratory.collection' : 'admin.laboratory.execute', params: { orderItemId: item.id } })
        return
    }
    router.push({ name: 'admin.imaging.reports.view', params: { orderItemId: item.id } })
}

function payload() {
    return {
        ...form.value,
        constantes: constantes.value.map((item) => ({
            ...item,
            constante_id: Number(item.constante_id),
        })),
    }
}

async function saveDraft(): Promise<boolean> {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return false }
    saving.value = true
    try {
        await ConsultationService.save(orderItemId.value, payload())
        await loadConsultation()
        toast.success('Brouillon enregistré.')
        return true
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible d’enregistrer le brouillon.')
        return false
    } finally {
        saving.value = false
    }
}

async function completeConsultation() {
    if (isConsultationLocked.value) { notifyLockedConsultation(); return }
    if (!form.value.diagnostic.trim()) {
        toast.error('Le diagnostic est obligatoire pour terminer la consultation.')
        return
    }
    if (!await saveDraft()) return

    saving.value = true
    try {
        await ConsultationService.complete(orderItemId.value)
        toast.success('Consultation terminée.')
        router.push({ name: 'admin.clinical.consultations.queue' })
    } catch {
        toast.error('Impossible de terminer la consultation.')
    } finally {
        saving.value = false
    }
}

watch(medicationSearch, () => {
    if (!prescriptionDialogOpen.value || medicationSource.value !== 'catalog') return
    if (medicationSearchTimer) clearTimeout(medicationSearchTimer)
    medicationSearchTimer = setTimeout(() => searchMedications(), 250)
})

watch(medicationSource, (source) => {
    medicationPrescription.value.medication_id = ''
    medicationPrescription.value.medication_name = ''
    if (source === 'catalog') searchMedications()
})

onBeforeUnmount(() => {
    medicationSearchController?.abort()
    if (medicationSearchTimer) clearTimeout(medicationSearchTimer)
})

onMounted(async () => {
    await Promise.all([
        fetchActiveConstantes(),
        fetchActiveMedicalInfos(),
        fetchPrestationUnits({ page: 1, per_page: 100, priced_only: true }),
        loadConsultation(),
    ])
    await loadRelatedClinicalDocuments()
})
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Consultation'" :back="{ name: 'admin.clinical.consultations.queue' }">
        <template #actions>
            <Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.clinical.consultations.queue' })">
                <ArrowLeft class="w-4 h-4" /> Retour à la file
            </Button>
        </template>

        <div v-if="loading" class="rounded-2xl border bg-card p-10 text-sm text-muted-foreground flex items-center justify-center gap-3">
            <span class="w-4 h-4 rounded-full border-2 border-muted-foreground/30 border-t-primary animate-spin" />
            Chargement du dossier...
        </div>

        <div v-else class="space-y-5">
            <!-- Bandeau patient -->
            <div class="relative overflow-hidden rounded-2xl border bg-card">
                <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" />
                <div class="px-6 pb-6 -mt-8">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                        <div class="flex items-end gap-4 min-w-0">
                            <div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center shrink-0">
                                <span class="text-lg font-bold text-primary uppercase">{{ patientInitials }}</span>
                            </div>
                            <div class="pb-1 min-w-0">
                                <h2 class="text-lg font-bold truncate">{{ patient?.full_name ?? 'Patient' }}</h2>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    <code class="text-xs bg-background px-2 py-0.5 rounded font-mono text-muted-foreground">Admission #{{ entry?.order?.visit?.id ?? '—' }}</code>
                                    <Badge variant="outline">{{ entry?.prestation_unit?.prestation?.name ?? 'Consultation' }}</Badge>
                                    <span class="inline-flex items-center text-xs bg-emerald-50 text-emerald-700 dark:bg-emerald-950 px-2 py-0.5 rounded-full font-medium">
                                        {{ consultationStatusLabel }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="text-sm text-muted-foreground sm:text-right space-y-0.5">
                            <p>Arrivée : {{ entry?.order?.visit?.arrival_at ? formatDate(entry.order.visit.arrival_at, true) : '—' }}</p>
                            <p>Responsable : {{ consultation?.doctor?.full_name ?? 'Vous' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grille principale : patient à gauche, consultation à droite -->
            <div class="grid grid-cols-1 lg:grid-cols-[340px_minmax(0,1fr)] gap-5 items-start">

                <!-- Colonne gauche : patient, constantes, informations essentielles -->
                <aside class="space-y-5 lg:sticky lg:top-5">
                    <section class="rounded-2xl border bg-card overflow-hidden">
                        <div class="flex items-center gap-2 px-5 py-4 border-b">
                            <span class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <UserRound class="w-4 h-4" />
                            </span>
                            <div>
                                <h2 class="text-sm font-semibold leading-none">Contexte de prise en charge</h2>
                                <p class="text-xs text-muted-foreground mt-1">Informations liées à cet acte</p>
                            </div>
                        </div>
                        <div class="px-5 py-4 text-sm space-y-3">
                            <div class="flex justify-between gap-3"><span class="text-muted-foreground">Unité</span><span class="text-right font-medium">{{ entry?.order?.unit?.name ?? '—' }}</span></div>
                            <div class="flex justify-between gap-3"><span class="text-muted-foreground">Responsable</span><span class="text-right font-medium">{{ consultation?.doctor?.full_name ?? 'Vous' }}</span></div>
                            <div class="flex justify-between gap-3 items-center"><span class="text-muted-foreground">État</span><Badge variant="outline">{{ consultationStatusLabel }}</Badge></div>
                        </div>
                    </section>

                    <section class="rounded-2xl border bg-card overflow-hidden">
                        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-rose-500/10 text-rose-600 flex items-center justify-center shrink-0">
                                    <HeartPulse class="w-4 h-4" />
                                </span>
                                <div>
                                    <h2 class="text-sm font-semibold leading-none">Constantes vitales</h2>
                                    <p class="text-xs text-muted-foreground mt-1">{{ constantes.length }} enregistrée{{ constantes.length > 1 ? 's' : '' }}</p>
                                </div>
                            </div>
                            <Button v-if="!isConsultationLocked" variant="ghost" size="icon" title="Ajouter une constante" @click="openConstanteDialog"><Plus class="w-4 h-4" /></Button>
                        </div>
                        <div class="px-5 py-4 space-y-2">
                            <div v-for="(item, index) in constantes" :key="`${item.constante_id}-${index}`" class="flex items-center justify-between gap-2 rounded-lg bg-muted/40 px-3 py-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium truncate">{{ activeConstantes.find((constant) => constant.id === Number(item.constante_id))?.name ?? 'Constante' }}</p>
                                    <p v-if="item.comment" class="text-xs text-muted-foreground truncate">{{ item.comment }}</p>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <span class="text-sm font-semibold">{{ item.value }}</span>
                                    <Button v-if="!isConsultationLocked" variant="ghost" size="icon" class="h-7 w-7" title="Retirer" @click="removeConstante(index)"><Trash2 class="w-3.5 h-3.5" /></Button>
                                </div>
                            </div>
                            <p v-if="!constantes.length" class="rounded-lg border border-dashed px-4 py-5 text-sm text-muted-foreground text-center">Aucune constante saisie.</p>
                        </div>
                    </section>

                    <section class="rounded-2xl border bg-card overflow-hidden">
                        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
                                    <Activity class="w-4 h-4" />
                                </span>
                                <div>
                                    <h2 class="text-sm font-semibold leading-none">Informations médicales</h2>
                                    <p class="text-xs text-muted-foreground mt-1">Antécédents, allergies, données du patient</p>
                                </div>
                            </div>
                            <Button v-if="!isConsultationLocked" variant="ghost" size="icon" title="Ajouter une information" @click="openMedicalInfoDialog"><Plus class="w-4 h-4" /></Button>
                        </div>
                        <div class="px-5 py-4 space-y-2">
                            <div v-for="item in recordedMedicalInfos" :key="item.id" class="flex items-start justify-between gap-2 rounded-lg bg-muted/40 px-3 py-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium truncate">{{ item.label }}</p>
                                    <p class="text-sm text-muted-foreground truncate">{{ Array.isArray(item.value) ? item.value.join(', ') : item.value }}</p>
                                </div>
                                <Button v-if="!isConsultationLocked" variant="ghost" size="icon" class="h-7 w-7 shrink-0" title="Retirer" @click="removeMedicalInfo(item.id)"><Trash2 class="w-3.5 h-3.5" /></Button>
                            </div>
                            <p v-if="!recordedMedicalInfos.length" class="rounded-lg border border-dashed px-4 py-5 text-sm text-muted-foreground text-center">Aucune information ajoutée.</p>
                        </div>
                    </section>
                </aside>

                <!-- Colonne droite : contenu de la consultation -->
                <main class="space-y-5">
                    <section class="rounded-2xl border bg-card p-5 sm:p-6 space-y-4">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <NotebookPen class="w-4 h-4" />
                            </span>
                            <div>
                                <h2 class="text-base font-semibold leading-none">Évaluation clinique</h2>
                                <p class="text-sm text-muted-foreground mt-1">Documentez la consultation avant de la terminer</p>
                            </div>
                        </div>
                        <Field><FieldLabel>Motif de consultation</FieldLabel><Textarea v-model="form.chief_complaint" rows="3" :disabled="isConsultationLocked" /></Field>
                        <Field><FieldLabel>Antécédents cliniques</FieldLabel><Textarea v-model="form.history" rows="3" :disabled="isConsultationLocked" /></Field>
                    </section>

                    <section class="rounded-2xl border bg-card p-5 sm:p-6 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-violet-500/10 text-violet-600 flex items-center justify-center shrink-0">
                                <Pill class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-base font-semibold leading-none">Prescription</h2>
                                <p class="text-sm text-muted-foreground mt-1 truncate">Médicaments et examens complémentaires</p>
                            </div>
                        </div>
                        <Button v-if="!isConsultationLocked" variant="outline" class="gap-2 shrink-0" @click="openPrescriptionDialog"><Pill class="w-4 h-4" /> Prescrire</Button>
                    </section>

                    <section v-if="consultationPrescriptions.length" class="rounded-2xl border bg-card p-5 sm:p-6 space-y-3">
                        <div><h2 class="text-base font-semibold">Prescriptions de cette consultation</h2><p class="text-sm text-muted-foreground">Médicaments prescrits depuis cet acte</p></div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div v-for="prescription in consultationPrescriptions" :key="prescription.id" class="rounded-lg bg-muted/40 p-3">
                                <p class="text-xs text-muted-foreground">Prescription #{{ prescription.id }}</p>
                                <p class="text-sm font-medium">{{ prescription.items?.map((item: any) => item.medication?.brand?.name ?? item.medication?.code ?? item.medication_name ?? 'Médicament').join(', ') || 'Médicament prescrit' }}</p>
                            </div>
                        </div>
                    </section>

                    <section v-if="diagnosticOrderItems.length" class="rounded-2xl border bg-card p-5 sm:p-6 space-y-3">
                        <div><h2 class="text-base font-semibold">Examens demandés</h2><p class="text-sm text-muted-foreground">Biologie et imagerie prescrites pendant la prise en charge</p></div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <button v-for="item in diagnosticOrderItems" :key="item.id" type="button" class="rounded-lg bg-muted/40 p-3 text-left transition-colors hover:bg-muted/70" @click="openDiagnosticItem(item)">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium truncate">{{ diagnosticItemLabel(item) }}</p>
                                        <p class="text-xs text-muted-foreground">{{ item.prestation_unit?.unit?.name ?? 'Unité non renseignée' }}</p>
                                    </div>
                                    <Badge variant="outline">{{ diagnosticItemModule(item) === 'laboratory' ? 'Biologie' : 'Imagerie' }}</Badge>
                                </div>
                                <div class="mt-3 flex items-center justify-between gap-2 text-xs">
                                    <span class="text-muted-foreground">{{ diagnosticStatusLabel(item) }}</span>
                                    <span v-if="diagnosticItemResult(item)" class="inline-flex items-center gap-1 text-emerald-700"><Eye class="w-3.5 h-3.5" /> Voir résultat</span>
                                </div>
                            </button>
                        </div>
                    </section>

                    <section v-if="laboratoryResults.length || imagingReports.some((report: any) => report.validated_at)" class="rounded-2xl border bg-card p-5 sm:p-6 space-y-3">
                        <div><h2 class="text-base font-semibold">Résultats complémentaires</h2><p class="text-sm text-muted-foreground">Résultats disponibles pour cette admission</p></div>
                        <div class="flex flex-wrap gap-2">
                            <Button v-for="laboratoryResult in laboratoryResults" :key="`lab-${laboratoryResult.id}`" variant="outline" size="sm" class="gap-2" @click="router.push({ name: 'admin.laboratory.results.view', params: { orderItemId: laboratoryResult.order_item_id } })">
                                <FlaskConical class="w-4 h-4" /> Résultat biologique #{{ laboratoryResult.id }}
                            </Button>
                            <Button v-for="imagingReport in imagingReports.filter((report: any) => report.validated_at)" :key="`imaging-${imagingReport.id}`" variant="outline" size="sm" class="gap-2" @click="router.push({ name: 'admin.imaging.reports.view', params: { orderItemId: imagingReport.order_item_id } })">
                                <ScanLine class="w-4 h-4" /> Compte-rendu imagerie #{{ imagingReport.id }}
                            </Button>
                        </div>
                    </section>

                    <section class="rounded-2xl border bg-card p-5 sm:p-6 space-y-4">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-sky-500/10 text-sky-600 flex items-center justify-center shrink-0">
                                <Stethoscope class="w-4 h-4" />
                            </span>
                            <div>
                                <h2 class="text-base font-semibold leading-none">Examen et conclusion</h2>
                                <p class="text-sm text-muted-foreground mt-1">Examen clinique, diagnostic et conduite à tenir</p>
                            </div>
                        </div>
                        <Field><FieldLabel>Examen clinique</FieldLabel><Textarea v-model="form.physical_exam" rows="4" :disabled="isConsultationLocked" /></Field>
                        <Field><FieldLabel>Diagnostic</FieldLabel><Textarea v-model="form.diagnostic" rows="4" :disabled="isConsultationLocked" /></Field>
                        <Field><FieldLabel>Conduite à tenir</FieldLabel><Textarea v-model="form.treatment_plan" rows="4" :disabled="isConsultationLocked" /></Field>
                    </section>

                    <div v-if="!isConsultationLocked" class="rounded-2xl border bg-card p-5 sm:p-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <Button variant="outline" :disabled="saving" @click="saveDraft"><Save class="mr-2 w-4 h-4" /> Enregistrer le brouillon</Button>
                        <Button :disabled="saving || !form.diagnostic.trim()" @click="completeConsultation"><Check class="mr-2 w-4 h-4" /> Terminer la consultation</Button>
                    </div>
                    <div v-else class="rounded-2xl border border-dashed bg-muted/40 p-5 text-sm text-muted-foreground">
                        Cette consultation est clôturée. Le dossier est consultable en lecture seule.
                    </div>
                </main>
            </div>
        </div>

        <Dialog v-model:open="constanteDialogOpen">
            <DialogContent class="sm:max-w-md"><DialogHeader><DialogTitle>Ajouter une constante</DialogTitle><DialogDescription>Saisissez une constante vitale pour cette consultation.</DialogDescription></DialogHeader><div class="space-y-4"><Field><FieldLabel>Constante</FieldLabel><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal" :class="!newConstante.constante_id && 'text-muted-foreground'"><span class="truncate">{{ selectedOptionLabel(constanteOptions, newConstante.constante_id, 'Choisir une constante') }}</span></Button></PopoverTrigger><CustomSelect :options="constanteOptions" :model-value="newConstante.constante_id" searchable search-placeholder="Rechercher une constante..." @update:model-value="(value) => (newConstante.constante_id = value as string)" /></Popover></Field><Field><FieldLabel>Valeur</FieldLabel><Input v-model="newConstante.value" type="number" /></Field><Field><FieldLabel>Commentaire</FieldLabel><Textarea v-model="newConstante.comment" rows="3" /></Field></div><DialogFooter><Button variant="outline" @click="constanteDialogOpen = false">Annuler</Button><Button @click="addConstante">Ajouter</Button></DialogFooter></DialogContent>
        </Dialog>

        <Dialog v-model:open="medicalInfoDialogOpen">
            <DialogContent class="sm:max-w-md"><DialogHeader><DialogTitle>Ajouter une information médicale</DialogTitle><DialogDescription>Ajoutez une information structurée au dossier de consultation.</DialogDescription></DialogHeader><div class="space-y-4"><Field><FieldLabel>Information</FieldLabel><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal" :class="!newMedicalInfo.medical_info_id && 'text-muted-foreground'"><span class="truncate">{{ selectedOptionLabel(medicalInfoOptions, newMedicalInfo.medical_info_id, 'Choisir une information') }}</span></Button></PopoverTrigger><CustomSelect :options="medicalInfoOptions" :model-value="newMedicalInfo.medical_info_id" searchable search-placeholder="Rechercher une information..." @update:model-value="(value) => (newMedicalInfo.medical_info_id = value as string)" /></Popover></Field><Field v-if="selectedMedicalInfo"><FieldLabel>Valeur</FieldLabel><Textarea v-if="selectedMedicalInfo.type === 'long_text'" v-model="newMedicalInfo.value" rows="4" /><Select v-else-if="selectedMedicalInfo.type === 'select'" v-model="newMedicalInfo.value"><SelectTrigger><SelectValue placeholder="Choisir une valeur" /></SelectTrigger><SelectContent><SelectItem v-for="option in selectedMedicalInfo.options" :key="option" :value="option">{{ option }}</SelectItem></SelectContent></Select><label v-else-if="selectedMedicalInfo.type === 'boolean'" class="flex items-center gap-2 text-sm"><Switch :model-value="newMedicalInfo.value === 'true'" @update:model-value="(checked) => (newMedicalInfo.value = checked ? 'true' : 'false')" /> Oui</label><Input v-else v-model="newMedicalInfo.value" :type="selectedMedicalInfo.type === 'number' ? 'number' : selectedMedicalInfo.type === 'date' ? 'date' : 'text'" /></Field><Field><FieldLabel>Commentaire</FieldLabel><Textarea v-model="newMedicalInfo.comment" rows="3" /></Field></div><DialogFooter><Button variant="outline" @click="medicalInfoDialogOpen = false">Annuler</Button><Button @click="addMedicalInfo">Ajouter</Button></DialogFooter></DialogContent>
        </Dialog>

        <Dialog v-model:open="prescriptionDialogOpen">
            <DialogContent class="sm:max-w-3xl max-h-[90vh] overflow-y-auto">
                <DialogHeader><DialogTitle>Nouvelle prescription</DialogTitle><DialogDescription>Le prescripteur est automatiquement l’utilisateur connecté.</DialogDescription></DialogHeader>
                <Tabs v-model="prescriptionTab">
                    <TabsList class="grid grid-cols-2 w-full"><TabsTrigger value="medication"><Pill class="mr-2 w-4 h-4" /> Médicaments</TabsTrigger><TabsTrigger value="exam"><FlaskConical class="mr-2 w-4 h-4" /> Biologie / Imagerie</TabsTrigger></TabsList>
                    <TabsContent value="medication" class="space-y-4 pt-4">
                        <div class="grid grid-cols-2 gap-2 rounded-xl border bg-muted/20 p-2">
                            <Button :variant="medicationSource === 'catalog' ? 'default' : 'outline'" @click="medicationSource = 'catalog'">Médicament du centre</Button>
                            <Button :variant="medicationSource === 'external' ? 'default' : 'outline'" @click="medicationSource = 'external'">Autre médicament</Button>
                        </div>

                        <template v-if="medicationSource === 'catalog'">
                            <Field><FieldLabel>Rechercher un médicament du catalogue</FieldLabel><Input v-model="medicationSearch" placeholder="Nom, DCI, dose ou code..." /></Field>
                            <div class="max-h-64 overflow-y-auto space-y-2 pr-1">
                                <button v-for="medication in medications" :key="medication.id" type="button" class="w-full rounded-lg border p-3 text-left transition-colors hover:border-primary/50" :class="medicationPrescription.medication_id === String(medication.id) ? 'border-primary bg-primary/5' : ''" @click="medicationPrescription.medication_id = String(medication.id)">
                                    <div class="flex items-start justify-between gap-3"><div><p class="text-sm font-semibold">{{ medicationName(medication) }}</p><p class="text-xs text-muted-foreground">{{ medication.code }}{{ medication.packagings?.[0]?.name ? ` · ${medication.packagings[0].name}` : '' }}</p></div><span class="text-sm font-semibold">{{ medicationPrice(medication) !== null ? `${medicationPrice(medication)?.toFixed(2)} FCFA` : 'Tarif non renseigné' }}</span></div>
                                </button>
                                <p v-if="medicationSearchLoading" class="py-6 text-center text-sm text-muted-foreground">Recherche en cours...</p>
                                <p v-else-if="!medications.length" class="py-6 text-center text-sm text-muted-foreground">Aucun médicament trouvé.</p>
                            </div>
                            <Button v-if="medicationPage < medicationLastPage" variant="outline" class="w-full" :disabled="medicationSearchLoading" @click="loadMoreMedications">Charger plus de médicaments</Button>
                        </template>

                        <div v-else class="rounded-xl border bg-muted/20 p-4 space-y-3">
                            <Field><FieldLabel>Médicament à prescrire</FieldLabel><Input v-model="medicationPrescription.medication_name" placeholder="Nom commercial, DCI, dosage ou présentation..." /></Field>
                            <p class="text-xs text-muted-foreground">Ce médicament n’est pas forcément disponible au centre. Il restera dans la prescription médicale, sans sortie de stock.</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3"><Field><FieldLabel>Quantité</FieldLabel><Input v-model="medicationPrescription.quantity" type="number" min="1" /></Field><Field><FieldLabel>Posologie</FieldLabel><Input v-model="medicationPrescription.dosage" placeholder="Ex: 500 mg" /></Field><Field><FieldLabel>Fréquence</FieldLabel><Input v-model="medicationPrescription.frequency" placeholder="Ex: 2 fois/jour" /></Field></div>
                        <Field><FieldLabel>Durée</FieldLabel><Input v-model="medicationPrescription.duration" placeholder="Ex: 5 jours" /></Field><Field><FieldLabel>Instructions</FieldLabel><Textarea v-model="medicationPrescription.instructions" rows="3" /></Field>
                    </TabsContent>
                    <TabsContent value="exam" class="space-y-4 pt-4"><p class="text-sm text-muted-foreground">Cette action crée une demande dans la file clinique de l’unité concernée.</p><Field><FieldLabel>Prestation</FieldLabel><Select v-model="diagnosticPrestationUnitId"><SelectTrigger><SelectValue placeholder="Choisir une prestation" /></SelectTrigger><SelectContent><SelectItem v-for="item in diagnosticPrestationUnits" :key="item.id" :value="String(item.id)">{{ item.prestation?.name }} · {{ item.unit?.name }}</SelectItem></SelectContent></Select></Field><div class="rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground flex items-center gap-2"><ScanLine class="w-4 h-4" /> Les demandes apparaîtront dans leur file de biologie ou d’imagerie.</div></TabsContent>
                </Tabs>
                <DialogFooter><Button variant="outline" @click="prescriptionDialogOpen = false">Annuler</Button><Button v-if="prescriptionTab === 'medication'" :disabled="prescriptionLoading || (medicationSource === 'catalog' ? !medicationPrescription.medication_id : !medicationPrescription.medication_name.trim())" @click="createMedicationPrescription"><Pill class="mr-2 w-4 h-4" /> Prescrire</Button><Button v-else :disabled="prescriptionLoading || !diagnosticPrestationUnitId" @click="createDiagnosticOrder"><FlaskConical class="mr-2 w-4 h-4" /> Créer la demande</Button></DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>