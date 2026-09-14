<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
    Badge,
    Button,
    CustomSelect,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Field,
    FieldError,
    FieldLabel,
    Input,
    Popover,
    PopoverTrigger,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Switch,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    Tabs,
    TabsContent,
    Textarea,
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper, CarePlanDialog } from '../components'
import {
    ConsultationService,
    CareService,
    MedicationsService,
    OrdersService,
    PatientDossierService,
    PatientMedicalInfoService,
    PharmacyService,
} from '@/services'
import { useConstantes, useMedicalInfos, useOrders, usePrestationUnits } from '@/composables'
import {
    Activity,
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    Check,
    CheckCircle2,
    CircleAlert,
    ClipboardPlus,
    CalendarPlus,
    FlaskConical,
    Eye,
    HeartPulse,
    Info,
    NotebookPen,
    Pencil,
    Pill,
    Plus,
    Save,
    ScanLine,
    Stethoscope,
    Trash2,
    UserRound,
    Clock,
} from 'lucide-vue-next'
import { formatDate } from '@/lib/utils'
import { toast } from 'vue-sonner'
import type { CareExecutionRecord, Order, OrderItem } from '@/types'
import { PermissionEnum } from '@/types'
import { useAuthStore } from '@/stores'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const orderItemId = computed(() => Number(route.params.orderItemId))
const { activeConstantes, fetchActiveConstantes } = useConstantes()
const { activeMedicalInfos, fetchActiveMedicalInfos } = useMedicalInfos()
const { prestationUnits, fetchPrestationUnits } = usePrestationUnits()
const { createOrder } = useOrders()

const loading = ref(true)
const saving = ref(false)
const entry = ref<any>(null)
const medicalInfoValues = ref<Record<number, { value: any; comment: string }>>({})
const constantes = ref<
    Array<{
        constante_id: string
        value: string
        comment: string
        unit?: string | null
        taken_at?: string | null
        abnormal?: boolean | null
        reference_min?: number | null
        reference_max?: number | null
    }>
>([])
const newConstante = ref({ constante_id: '', value: '', comment: '' })
const editingConstanteIndex = ref<number | null>(null)
const constanteDialogOpen = ref(false)
const constanteDetailsDialogOpen = ref(false)
const selectedConstante = ref<(typeof constantes.value)[number] | null>(null)
const selectedConstanteIndex = ref<number | null>(null)
const medicalInfoDialogOpen = ref(false)
const medicalInfoDetailsDialogOpen = ref(false)
const selectedMedicalInfoDetailsId = ref<number | null>(null)
const newMedicalInfo = ref({ medical_info_id: '', value: '', comment: '' })
const editingMedicalInfoId = ref<number | null>(null)
const prescriptionDialogOpen = ref(false)
const prescriptionDetailsDialogOpen = ref(false)
const selectedPrescription = ref<any | null>(null)
const medicationCatalogDialogOpen = ref(false)
const prescriptionMode = ref<'medication' | 'exam'>('medication')
const prescriptionTab = ref<'medication' | 'exam'>('medication')
const examType = ref<'laboratory' | 'imaging'>('laboratory')
const medications = ref<any[]>([])
const selectedMedication = ref<any | null>(null)
const medicationSearch = ref('')
const medicationSearchLoading = ref(false)
const medicationPage = ref(1)
const medicationLastPage = ref(1)
const medicationTotal = ref(0)
let medicationSearchTimer: ReturnType<typeof setTimeout> | null = null
let medicationSearchController: AbortController | null = null
const prescriptionLoading = ref(false)
const medicationSource = ref<'catalog' | 'external'>('catalog')
const medicationPrescription = ref({
    medication_id: '',
    medication_name: '',
    quantity: '1',
    dosage: '',
    frequency: '',
    duration: '',
    instructions: '',
})
const diagnosticPrestationUnitId = ref('')
const prescriptions = ref<any[]>([])
const patientConsultations = ref<any[]>([])
const diagnosticOrders = ref<Order[]>([])
const careExecutions = ref<CareExecutionRecord[]>([])
const laboratoryResults = ref<any[]>([])
const imagingReports = ref<any[]>([])
const clinicalValues = ref<Record<number, unknown>>({})
const clinicalValueErrors = ref<Record<number, string>>({})
const carePlanDialogOpen = ref(false)
const carePrestationUnits = computed(() => prestationUnits.value.filter((item) => item.prestation?.module_type === 'care' || item.prestation?.type === 'soin'))
const careStatusLabels: Record<CareExecutionRecord['status'], string> = {
    planned: 'À faire',
    started: 'En cours',
    completed: 'Terminé',
    cancelled: 'Annulé',
}
const careStatusClasses: Record<CareExecutionRecord['status'], string> = {
    planned: 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    started: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    completed: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    cancelled: 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
}

const patient = computed(() => entry.value?.order?.visit?.patient)
const canPlanCare = computed(() => auth.can(PermissionEnum.CREATE_CARE) && !isConsultationLocked.value)
const consultation = computed(() => entry.value?.consultation)
const clinicalTemplate = computed(() => consultation.value?.clinical_form_template ?? null)
const hasClinicalTemplate = computed(() => Boolean(clinicalTemplate.value?.sections?.length))
const patientInitials = computed(
    () =>
        patient.value?.full_name
            ?.split(' ')
            .filter(Boolean)
            .slice(0, 2)
            .map((part: string) => part[0])
            .join('')
            .toUpperCase() ?? '—',
)
const selectedMedicalInfo = computed(() =>
    activeMedicalInfos.value.find(
        (item) => item.id === Number(newMedicalInfo.value.medical_info_id),
    ),
)
const selectedMedicalInfoDetails = computed(() =>
    activeMedicalInfos.value.find((item) => item.id === selectedMedicalInfoDetailsId.value),
)
const recordedMedicalInfos = computed(() =>
    Object.entries(medicalInfoValues.value).map(([id, value]) => ({
        id: Number(id),
        label:
            activeMedicalInfos.value.find((item) => item.id === Number(id))?.label ??
            'Information médicale',
        group:
            activeMedicalInfos.value.find((item) => item.id === Number(id))?.group?.trim() ||
            'Autres informations',
        ...value,
    })),
)
const groupedMedicalInfos = computed(() => {
    const groups = new Map<string, typeof recordedMedicalInfos.value>()

    for (const item of recordedMedicalInfos.value) {
        if (!groups.has(item.group)) groups.set(item.group, [])
        groups.get(item.group)!.push(item)
    }

    return Array.from(groups, ([name, items]) => ({ name, items }))
})
const diagnosticPrestationUnits = computed(() =>
    prestationUnits.value.filter(
        (item) =>
            ['laboratory', 'imaging'].includes(item.prestation?.module_type ?? '') ||
            ['laboratoire', 'imagerie'].includes(item.prestation?.type ?? ''),
    ),
)
const examPrestationUnits = computed(() =>
    diagnosticPrestationUnits.value.filter((item) =>
        examType.value === 'laboratory'
            ? item.prestation?.module_type === 'laboratory' ||
              item.prestation?.type === 'laboratoire'
            : item.prestation?.module_type === 'imaging' || item.prestation?.type === 'imagerie',
    ),
)
const consultationPrescriptions = computed(() =>
    prescriptions.value.filter((prescription) => prescription.order_id === entry.value?.order?.id),
)
const otherPatientConsultations = computed(() =>
    patientConsultations.value.filter((item) => item.order_item_id !== orderItemId.value),
)
const diagnosticOrderItems = computed(() =>
    diagnosticOrders.value.flatMap((order) =>
        (order.items ?? []).filter((item) => {
            if (
                !String(order.notes ?? '').includes(
                    `Demande issue de la consultation #${orderItemId.value}`,
                )
            )
                return false
            const moduleType = item.prestation_unit?.prestation?.module_type
            return moduleType === 'laboratory' || moduleType === 'imaging'
        }),
    ),
)
const requestedLaboratoryItems = computed(() =>
    diagnosticOrderItems.value.filter((item) => diagnosticItemModule(item) === 'laboratory'),
)
const requestedImagingItems = computed(() =>
    diagnosticOrderItems.value.filter((item) => diagnosticItemModule(item) === 'imaging'),
)
const careToDo = computed(() =>
    careExecutions.value.filter((care) => ['planned', 'started'].includes(care.status)),
)
const laboratoryResultByOrderItem = computed(
    () => new Map(laboratoryResults.value.map((result) => [result.order_item_id, result])),
)
const imagingReportByOrderItem = computed(
    () => new Map(imagingReports.value.map((report) => [report.order_item_id, report])),
)
const validatedImagingReports = computed(() =>
    imagingReports.value.filter((report) => report.validated_at),
)
const isConsultationLocked = computed(() =>
    ['completed', 'cancelled'].includes(entry.value?.workflow_status ?? ''),
)
const consultationStatusLabel = computed(() => {
    if (entry.value?.workflow_status === 'completed') return 'Clôturée'
    if (entry.value?.workflow_status === 'cancelled') return 'Annulée'
    return entry.value?.workflow_status === 'in_progress' ? 'En cours' : 'Prête'
})
const constanteOptions = computed(() =>
    activeConstantes.value.map((constant) => ({
        value: String(constant.id),
        label: `${constant.name}${constant.unit ? ` (${constant.unit})` : ''}`,
    })),
)
const medicalInfoOptions = computed(() =>
    activeMedicalInfos.value.map((info) => ({
        value: String(info.id),
        label: info.label,
    })),
)

function selectedOptionLabel(
    options: { value: string; label: string }[],
    value: string,
    placeholder: string,
) {
    return options.find((option) => option.value === value)?.label ?? placeholder
}

function notifyLockedConsultation() {
    toast.error('Cette consultation est clôturée et ne peut plus être modifiée.')
}

function loadForm(item: any) {
    entry.value = item
    const document = item.consultation ?? {}
    constantes.value = normalizeConstantes(document.constantes ?? [])
    clinicalValues.value = Object.fromEntries(
        (document.clinical_values ?? []).map((item: any) => [item.field_id, item.value]),
    )
}

function normalizeConstantes(values: any[]) {
    return values.map((item: any) => ({
        constante_id: String(item.constante_id),
        value: item.value ?? '',
        comment: item.comment ?? '',
        unit: item.unit ?? null,
        taken_at: item.taken_at ?? item.created_at ?? null,
        abnormal: item.abnormal ?? null,
        reference_min: item.reference_min ?? null,
        reference_max: item.reference_max ?? null,
    }))
}

function clinicalInputType(fieldType: string) {
    return (
        (
            { integer: 'number', decimal: 'number', date: 'date', time: 'time' } as Record<
                string,
                string
            >
        )[fieldType] ?? 'text'
    )
}

function constanteStatus(item: {
    value: string
    abnormal?: boolean | null
    reference_min?: number | null
    reference_max?: number | null
}) {
    if (item.abnormal !== true) return item.abnormal === false ? 'normal' : null
    const value = Number(item.value)
    if (
        item.reference_max !== null &&
        item.reference_max !== undefined &&
        value > item.reference_max
    )
        return 'high'
    if (
        item.reference_min !== null &&
        item.reference_min !== undefined &&
        value < item.reference_min
    )
        return 'low'
    return 'abnormal'
}

function constanteStatusLabel(item: {
    value: string
    abnormal?: boolean | null
    reference_min?: number | null
    reference_max?: number | null
}) {
    const labels: Record<string, string> = {
        normal: 'Dans la norme',
        high: 'Élevée',
        low: 'Basse',
        abnormal: 'À surveiller',
    }

    return labels[constanteStatus(item) ?? ''] ?? 'Référence non disponible'
}

function constanteReferenceLabel(item: {
    reference_min?: number | null
    reference_max?: number | null
}) {
    if (item.reference_min === null && item.reference_max === null)
        return 'Référence non disponible'
    return `${item.reference_min ?? '—'} à ${item.reference_max ?? '—'}`
}

function constanteTakenAt(item: { taken_at?: string | null }) {
    if (!item.taken_at) return 'Prise non horodatée'
    return new Date(item.taken_at).toLocaleString('fr-FR', {
        dateStyle: 'short',
        timeStyle: 'short',
    })
}

function templateValue(fieldKey: string): string {
    const field = clinicalTemplate.value?.sections
        ?.flatMap((section: any) => section.fields ?? [])
        .find((item: any) => item.field_key === fieldKey)

    return field ? String(clinicalValues.value[field.id] ?? '') : ''
}

function validateRequiredClinicalFields(): boolean {
    const errors: Record<number, string> = {}
    let firstMissingFieldId: number | null = null

    for (const section of clinicalTemplate.value?.sections ?? []) {
        for (const field of section.fields ?? []) {
            if (!field.is_required) continue

            const value = clinicalValues.value[field.id]
            const empty = Array.isArray(value) ? value.length === 0 : value === null || value === undefined || String(value).trim() === ''
            if (empty) {
                errors[field.id] = 'Ce champ est obligatoire.'
                firstMissingFieldId ??= field.id
            }
        }
    }

    clinicalValueErrors.value = errors
    if (firstMissingFieldId !== null) {
        nextTick(() => {
            const fieldElement = document.getElementById(`clinical-field-${firstMissingFieldId}`)
            fieldElement?.scrollIntoView({ behavior: 'smooth', block: 'center' })
            fieldElement?.querySelector<HTMLElement>('input, textarea, button, select')?.focus()
        })
    }
    return Object.keys(errors).length === 0
}

// Les informations medicales sont rattachees au patient, pas a cette consultation.
async function loadPatientMedicalInfos() {
    const patientId = entry.value?.order?.visit?.patient?.id
    if (!patientId) {
        medicalInfoValues.value = {}
        return
    }
    try {
        const values = await PatientMedicalInfoService.getValues(patientId)
        medicalInfoValues.value = Object.fromEntries(
            values.map((item) => [
                item.medical_info_id,
                { value: item.value ?? '', comment: item.comment ?? '' },
            ]),
        )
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
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    editingConstanteIndex.value = null
    newConstante.value = { constante_id: '', value: '', comment: '' }
    constanteDialogOpen.value = true
}

function editConstante(index: number) {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    const item = constantes.value[index]
    if (!item) return
    editingConstanteIndex.value = index
    newConstante.value = {
        constante_id: item.constante_id ?? '',
        value: item.value ?? '',
        comment: item.comment ?? '',
    }
    constanteDialogOpen.value = true
}

function openConstanteDetails(index: number) {
    const item = constantes.value[index]
    if (!item) return
    selectedConstante.value = item
    selectedConstanteIndex.value = index
    constanteDetailsDialogOpen.value = true
}

function editSelectedConstante() {
    if (selectedConstanteIndex.value === null) return
    constanteDetailsDialogOpen.value = false
    editConstante(selectedConstanteIndex.value)
}

async function removeSelectedConstante() {
    if (selectedConstanteIndex.value === null) return
    await removeConstante(selectedConstanteIndex.value)
    constanteDetailsDialogOpen.value = false
    selectedConstante.value = null
    selectedConstanteIndex.value = null
}

async function persistConstantes(): Promise<boolean> {
    try {
        const savedConsultation = await ConsultationService.save(orderItemId.value, {
            constantes: constantes.value.map((item) => ({
                ...item,
                constante_id: Number(item.constante_id),
                value: item.value === null || item.value === undefined ? null : String(item.value),
            })),
        })
        if (Array.isArray(savedConsultation?.constantes)) {
            constantes.value = normalizeConstantes(savedConsultation.constantes)
        }
        return true
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible d’enregistrer les constantes.')
        return false
    }
}

async function saveConstante() {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    if (!newConstante.value.constante_id || !newConstante.value.value) {
        toast.error('Choisissez une constante et saisissez sa valeur.')
        return
    }

    const previous = [...constantes.value]
    if (editingConstanteIndex.value === null) {
        constantes.value.push({ ...newConstante.value })
    } else {
        constantes.value[editingConstanteIndex.value] = { ...newConstante.value }
    }

    if (!(await persistConstantes())) {
        constantes.value = previous
        return
    }

    constanteDialogOpen.value = false
    editingConstanteIndex.value = null
    toast.success('Constante enregistrée.')
}

async function removeConstante(index: number) {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    const previous = [...constantes.value]
    constantes.value.splice(index, 1)
    if (!(await persistConstantes())) constantes.value = previous
}

function openMedicalInfoDialog() {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    editingMedicalInfoId.value = null
    newMedicalInfo.value = { medical_info_id: '', value: '', comment: '' }
    medicalInfoDialogOpen.value = true
}

function editMedicalInfo(id: number) {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    const item = medicalInfoValues.value[id]
    if (!item) return
    editingMedicalInfoId.value = id
    newMedicalInfo.value = {
        medical_info_id: String(id),
        value: typeof item.value === 'boolean' ? String(item.value) : String(item.value ?? ''),
        comment: item.comment ?? '',
    }
    medicalInfoDialogOpen.value = true
}

function openMedicalInfoDetails(id: number) {
    if (!medicalInfoValues.value[id]) return
    selectedMedicalInfoDetailsId.value = id
    medicalInfoDetailsDialogOpen.value = true
}

function editSelectedMedicalInfo() {
    if (selectedMedicalInfoDetailsId.value === null) return
    medicalInfoDetailsDialogOpen.value = false
    editMedicalInfo(selectedMedicalInfoDetailsId.value)
}

async function removeSelectedMedicalInfo() {
    if (selectedMedicalInfoDetailsId.value === null) return
    await removeMedicalInfo(selectedMedicalInfoDetailsId.value)
    medicalInfoDetailsDialogOpen.value = false
    selectedMedicalInfoDetailsId.value = null
}

async function addMedicalInfo() {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    const patientId = entry.value?.order?.visit?.patient?.id
    if (!newMedicalInfo.value.medical_info_id || newMedicalInfo.value.value === '' || !patientId) {
        toast.error('Choisissez une information médicale et saisissez sa valeur.')
        return
    }

    const medicalInfoId = Number(newMedicalInfo.value.medical_info_id)
    const value =
        selectedMedicalInfo.value?.type === 'boolean'
            ? newMedicalInfo.value.value === 'true'
            : newMedicalInfo.value.value

    try {
        await PatientMedicalInfoService.saveValue(patientId, medicalInfoId, {
            value,
            comment: newMedicalInfo.value.comment || null,
        })
        medicalInfoValues.value[medicalInfoId] = { value, comment: newMedicalInfo.value.comment }
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible d’enregistrer cette information médicale.')
        return
    }

    medicalInfoDialogOpen.value = false
    editingMedicalInfoId.value = null
    toast.success('Information médicale enregistrée.')
}

async function removeMedicalInfo(id: number) {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    const patientId = entry.value?.order?.visit?.patient?.id
    if (!patientId) return
    try {
        await PatientMedicalInfoService.deleteValue(patientId, id)
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de retirer cette information médicale.')
        return
    }

    delete medicalInfoValues.value[id]
    toast.success('Information médicale retirée.')
}

function medicationPrice(medication: any): number | null {
    const prices = medication.packagings?.flatMap((packaging: any) => packaging.prices ?? []) ?? []
    const price = prices.find((item: any) => item.insurance_id === null) ?? prices[0]
    return price ? Number(price.price) : null
}

function medicationName(medication: any): string {
    return (
        [medication.brand?.name, medication.dci?.name, medication.dose].filter(Boolean).join(' ') ||
        medication.code
    )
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
        medicationTotal.value = response.meta.total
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

function openMedicationCatalogDialog() {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    medicationSearch.value = ''
    prescriptionDialogOpen.value = false
    medicationCatalogDialogOpen.value = true
    searchMedications(1)
}

function selectMedication(medication: any) {
    selectedMedication.value = medication
    medicationPrescription.value.medication_id = String(medication.id)
    medicationPrescription.value.medication_name = ''
    medicationCatalogDialogOpen.value = false
    prescriptionMode.value = 'medication'
    prescriptionDialogOpen.value = true
}

function openPrescriptionDialog() {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    medicationSource.value = 'catalog'
    selectedMedication.value = null
    medicationPrescription.value = {
        medication_id: '',
        medication_name: '',
        quantity: '1',
        dosage: '',
        frequency: '',
        duration: '',
        instructions: '',
    }
    diagnosticPrestationUnitId.value = ''
    medicationSearch.value = ''
    prescriptionMode.value = 'medication'
    prescriptionTab.value = 'medication'
    prescriptionDialogOpen.value = true
}

function openExamDialog() {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    diagnosticPrestationUnitId.value = ''
    examType.value = 'laboratory'
    prescriptionMode.value = 'exam'
    prescriptionTab.value = 'exam'
    prescriptionDialogOpen.value = true
}

async function createMedicationPrescription() {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    const usesCatalog = medicationSource.value === 'catalog'
    if (
        !entry.value?.order?.visit?.id ||
        (usesCatalog && !medicationPrescription.value.medication_id) ||
        (!usesCatalog && !medicationPrescription.value.medication_name.trim())
    ) {
        toast.error(
            usesCatalog ? 'Sélectionnez un médicament.' : 'Saisissez le médicament à prescrire.',
        )
        return
    }
    prescriptionLoading.value = true
    try {
        await PharmacyService.createPrescription({
            visit_id: entry.value.order.visit.id,
            order_id: entry.value.order.id,
            items: [
                {
                    medication_id: usesCatalog
                        ? Number(medicationPrescription.value.medication_id)
                        : null,
                    medication_name: usesCatalog
                        ? null
                        : medicationPrescription.value.medication_name.trim(),
                    quantity: Number(medicationPrescription.value.quantity),
                    dosage: medicationPrescription.value.dosage || null,
                    frequency: medicationPrescription.value.frequency || null,
                    duration: medicationPrescription.value.duration || null,
                    instructions: medicationPrescription.value.instructions || null,
                },
            ],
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
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    const prestationUnit = diagnosticPrestationUnits.value.find(
        (item) => item.id === Number(diagnosticPrestationUnitId.value),
    )
    if (!entry.value?.order?.visit?.id || !prestationUnit) {
        toast.error('Sélectionnez une prestation de biologie ou d’imagerie.')
        return
    }
    const orderType =
        prestationUnit.prestation?.module_type === 'imaging' ||
        prestationUnit.prestation?.type === 'imagerie'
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
    const [
        prescriptionResponse,
        consultationResponse,
        ordersResponse,
        laboratoryResponse,
        imagingResponse,
        careResponse,
    ] = await Promise.all([
        PharmacyService.getPrescriptions({ visit_id: visitId, page: 1, per_page: 100 }),
        PatientDossierService.getConsultations(patientId, { page: 1, per_page: 20 }),
        OrdersService.getAll({ visit_id: visitId, page: 1, per_page: 100 }),
        PatientDossierService.getLaboratoryResults(patientId, { page: 1, per_page: 100 }),
        PatientDossierService.getImagingReports(patientId, { page: 1, per_page: 100 }),
        auth.can(PermissionEnum.VIEW_CARE)
            ? CareService.getAll({ visit_id: visitId, page: 1, per_page: 100 })
            : Promise.resolve({ data: [] }),
    ])
    prescriptions.value = prescriptionResponse.data
    patientConsultations.value = consultationResponse.data
    diagnosticOrders.value = ordersResponse.data
    laboratoryResults.value = laboratoryResponse.data
    imagingReports.value = imagingResponse.data
    careExecutions.value = careResponse.data
}

function careLabel(care: CareExecutionRecord): string {
    return care.order_item?.prestation_unit?.prestation?.name ?? 'Soin'
}

function careDate(care: CareExecutionRecord): string {
    const date = care.planned_at ?? care.started_at ?? care.created_at
    return date ? formatDate(date, true) : 'Date non définie'
}

function openCareExecution(care: CareExecutionRecord) {
    router.push({ name: 'admin.care.execute', params: { orderItemId: care.order_item_id } })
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

function requestedExamDate(item: OrderItem): string {
    const timestamp = item.created_at ?? item.order?.created_at
    return timestamp ? formatDate(timestamp, true) : 'Date de prescription inconnue'
}

function resultDate(value: any): string {
    const date = value?.validated_at ?? value?.updated_at ?? value?.created_at
    if (!date) return 'Date inconnue'

    return formatDate(date)
}

function prescriptionDate(value: any): string {
    const date = value?.prescribed_at ?? value?.created_at
    if (!date) return 'Date inconnue'

    return formatDate(date)
}

function openPrescriptionDetails(prescription: any) {
    selectedPrescription.value = prescription
    prescriptionDetailsDialogOpen.value = true
}

function resultName(value: any, fallback: string): string {
    return value?.order_item?.prestation_unit?.prestation?.name ?? fallback
}

function openDiagnosticItem(item: OrderItem) {
    const moduleType = diagnosticItemModule(item)
    const result = diagnosticItemResult(item)
    if (moduleType === 'laboratory') {
        router.push({
            name: result
                ? 'admin.laboratory.results.view'
                : item.workflow_status === 'ready'
                  ? 'admin.laboratory.collection'
                  : 'admin.laboratory.execute',
            params: { orderItemId: item.id },
        })
        return
    }
    router.push({ name: 'admin.imaging.reports.view', params: { orderItemId: item.id } })
}

function payload() {
    return {
        clinical_values: Object.entries(clinicalValues.value).map(([fieldId, value]) => ({
            field_id: Number(fieldId),
            value,
        })),
    }
}

async function saveDraft(): Promise<boolean> {
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return false
    }
    if (!validateRequiredClinicalFields()) {
        toast.error('Veuillez renseigner les champs obligatoires.')
        return false
    }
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
    if (isConsultationLocked.value) {
        notifyLockedConsultation()
        return
    }
    if (!validateRequiredClinicalFields()) {
        toast.error('Veuillez renseigner les champs obligatoires.')
        return
    }

    if (!(await saveDraft())) return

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
    if (
        (!prescriptionDialogOpen.value && !medicationCatalogDialogOpen.value) ||
        prescriptionMode.value !== 'medication' ||
        medicationSource.value !== 'catalog'
    )
        return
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

watch(orderItemId, async (currentId, previousId) => {
    if (currentId === previousId || !Number.isInteger(currentId) || currentId <= 0) return

    await loadConsultation()
    await loadRelatedClinicalDocuments()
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
    <AdminWrapper
        :title="patient?.full_name ?? 'Consultation'"
        :back="{ name: 'admin.clinical.consultations.queue' }"
    >
        <template #actions>
            <Button
                variant="outline"
                class="gap-2"
                @click="router.push({ name: 'admin.clinical.consultations.queue' })"
            >
                <ArrowLeft class="w-4 h-4" /> Retour à la file
            </Button>
        </template>

        <CarePlanDialog
            v-if="entry?.order?.visit?.id && orderItemId"
            v-model:open="carePlanDialogOpen"
            :visit-id="entry.order.visit.id"
            :encounter-id="entry.encounter_id ?? entry.order.encounter_id"
            :order-item-id="orderItemId"
            :patient-name="patient?.full_name"
            :prestation-units="carePrestationUnits"
            @created="loadRelatedClinicalDocuments"
        />

        <div
            v-if="loading"
            class="rounded-2xl border bg-card p-10 text-sm text-muted-foreground flex items-center justify-center gap-3"
        >
            <span
                class="w-4 h-4 rounded-full border-2 border-muted-foreground/30 border-t-primary animate-spin"
            />
            Chargement du dossier...
        </div>

        <div v-else class="space-y-5">
            <!-- Bandeau patient -->
            <div class="relative overflow-hidden rounded-2xl border bg-card">
                <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" />
                <div class="px-6 pb-6 -mt-8">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                        <div class="flex items-end gap-4 min-w-0">
                            <div
                                class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center shrink-0"
                            >
                                <span class="text-lg font-bold text-primary uppercase">{{
                                    patientInitials
                                }}</span>
                            </div>
                            <div class="pb-1 min-w-0">
                                <h2 class="text-lg font-bold truncate">
                                    {{ patient?.full_name ?? 'Patient' }}
                                </h2>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    <code
                                        class="text-xs bg-background px-2 py-0.5 rounded font-mono text-muted-foreground"
                                        >Admission #{{ entry?.order?.visit?.id ?? '—' }}</code
                                    >
                                    <Badge variant="outline">{{
                                        entry?.prestation_unit?.prestation?.name ?? 'Consultation'
                                    }}</Badge>
                                    <span
                                        class="inline-flex items-center text-xs bg-emerald-50 text-emerald-700 dark:bg-emerald-950 px-2 py-0.5 rounded-full font-medium"
                                    >
                                        {{ consultationStatusLabel }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="text-sm text-muted-foreground sm:text-right space-y-0.5">
                            <p>
                                Arrivée :
                                {{
                                    entry?.order?.visit?.arrival_at
                                        ? formatDate(entry.order.visit.arrival_at, true)
                                        : '—'
                                }}
                            </p>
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
                            <span
                                class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0"
                            >
                                <UserRound class="w-4 h-4" />
                            </span>
                            <div>
                                <h2 class="text-sm font-semibold leading-none">
                                    Contexte de prise en charge
                                </h2>
                                <p class="text-xs text-muted-foreground mt-1">
                                    Informations liées à cet acte
                                </p>
                            </div>
                        </div>
                        <div class="px-5 py-4 text-sm space-y-3">
                            <div class="flex justify-between gap-3">
                                <span class="text-muted-foreground">Unité</span
                                ><span class="text-right font-medium">{{
                                    entry?.order?.unit?.name ?? '—'
                                }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-muted-foreground">Responsable</span
                                ><span class="text-right font-medium">{{
                                    consultation?.doctor?.full_name ?? 'Vous'
                                }}</span>
                            </div>
                            <div class="flex justify-between gap-3 items-center">
                                <span class="text-muted-foreground">État</span
                                ><Badge variant="outline">{{ consultationStatusLabel }}</Badge>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border bg-card overflow-hidden">
                        <div class="flex items-center gap-2 px-5 py-4 border-b">
                            <span
                                class="w-8 h-8 rounded-lg bg-sky-500/10 text-sky-600 flex items-center justify-center shrink-0"
                            >
                                <Stethoscope class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm font-semibold leading-none">
                                    Autres consultations
                                </h2>
                                <p class="text-xs text-muted-foreground mt-1">
                                    Historique de ce patient
                                </p>
                            </div>
                        </div>
                        <div class="px-5 py-4 space-y-2">
                            <button
                                v-for="otherConsultation in otherPatientConsultations"
                                :key="otherConsultation.id"
                                type="button"
                                class="w-full rounded-lg border px-3 py-2.5 text-left transition-colors hover:bg-muted/60"
                                @click="
                                    router.push({
                                        name: 'admin.consultations.execute',
                                        params: { orderItemId: otherConsultation.order_item_id },
                                    })
                                "
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <p class="min-w-0 truncate text-sm font-semibold">
                                        Consultation du
                                        {{ formatDate(otherConsultation.created_at ?? new Date()) }}
                                    </p>
                                    <Eye class="w-4 h-4 shrink-0 text-muted-foreground" />
                                </div>
                                <p class="mt-1 truncate text-xs text-muted-foreground">
                                    {{ otherConsultation.doctor?.full_name ?? '—' }}
                                </p>
                            </button>
                            <p
                                v-if="!otherPatientConsultations.length"
                                class="rounded-lg border border-dashed px-3 py-3 text-sm text-muted-foreground"
                            >
                                Aucune autre consultation pour ce patient.
                            </p>
                        </div>
                    </section>

                    <section class="rounded-2xl border bg-card overflow-hidden">
                        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b">
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0"
                                >
                                    <Activity class="w-4 h-4" />
                                </span>
                                <div>
                                    <h2 class="text-sm font-semibold leading-none">
                                        Informations médicales
                                    </h2>
                                    <p class="text-xs text-muted-foreground mt-1">
                                        Données du patient
                                    </p>
                                </div>
                            </div>
                            <Button
                                v-if="!isConsultationLocked"
                                variant="ghost"
                                size="icon"
                                title="Ajouter une information"
                                @click="openMedicalInfoDialog"
                                ><Plus class="w-4 h-4"
                            /></Button>
                        </div>
                        <div class="px-5 py-4 space-y-5">
                            <section
                                v-for="group in groupedMedicalInfos"
                                :key="group.name"
                                class="space-y-2"
                            >
                                <h3
                                    class="border-b pb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground"
                                >
                                    {{ group.name }}
                                </h3>
                                <div class="divide-y divide-dashed">
                                    <div
                                        v-for="item in group.items"
                                        :key="item.id"
                                        class="flex items-center justify-between gap-3"
                                    >
                                        <p class="min-w-0 truncate text-sm font-semibold">
                                            {{ item.label }}
                                        </p>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span
                                                class="max-w-40 truncate text-sm font-bold text-primary"
                                            >
                                                {{
                                                    Array.isArray(item.value)
                                                        ? item.value.join(', ')
                                                        : item.value
                                                }}
                                            </span>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="h-7 w-7"
                                                title="Voir les détails"
                                                @click="openMedicalInfoDetails(item.id)"
                                                ><Info class="w-3.5 h-3.5"
                                            /></Button>
                                        </div>
                                    </div>
                                </div>
                            </section>
                            <p
                                v-if="!recordedMedicalInfos.length"
                                class="rounded-lg border border-dashed px-4 py-5 text-sm text-muted-foreground text-center"
                            >
                                Aucune information ajoutée.
                            </p>
                        </div>
                    </section>

                    <section class="rounded-2xl border bg-card overflow-hidden">
                        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b">
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-8 h-8 rounded-lg bg-rose-500/10 text-rose-600 flex items-center justify-center shrink-0"
                                >
                                    <HeartPulse class="w-4 h-4" />
                                </span>
                                <div>
                                    <h2 class="text-sm font-semibold leading-none">
                                        Constantes vitales
                                    </h2>
                                    <p class="text-xs text-muted-foreground mt-1">
                                        {{ constantes.length }} enregistrée{{
                                            constantes.length > 1 ? 's' : ''
                                        }}
                                    </p>
                                </div>
                            </div>
                            <Button
                                v-if="!isConsultationLocked"
                                variant="ghost"
                                size="icon"
                                title="Ajouter une constante"
                                @click="openConstanteDialog"
                                ><Plus class="w-4 h-4"
                            /></Button>
                        </div>
                        <div class="px-5 py-4 space-y-2 divide-y">
                            <div
                                v-for="(item, index) in constantes"
                                :key="`${item.constante_id}-${index}`"
                                class="flex items-center justify-between"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <!-- <CheckCircle2 v-if="constanteStatus(item) === 'normal'" class="w-4 h-4 shrink-0 text-emerald-600" />
                                    <CircleAlert v-else class="w-4 h-4 shrink-0 text-amber-600" /> -->
                                    <p class="text-sm font-semibold truncate">
                                        {{
                                            activeConstantes.find(
                                                (c) => c.id === Number(item.constante_id),
                                            )?.name ?? 'Constante'
                                        }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span
                                        class="text-sm font-bold whitespace-nowrap"
                                        :class="
                                            constanteStatus(item) === 'high'
                                                ? 'text-rose-700'
                                                : constanteStatus(item) === 'low'
                                                  ? 'text-blue-700'
                                                  : constanteStatus(item) === 'normal'
                                                    ? 'text-emerald-700'
                                                    : 'text-amber-700'
                                        "
                                    >
                                        {{ item.value
                                        }}<span
                                            v-if="item.unit"
                                            class="ml-0.5 text-xs font-medium"
                                            >{{ item.unit }}</span
                                        >
                                    </span>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="h-7 w-7"
                                        title="Voir les détails"
                                        @click="openConstanteDetails(index)"
                                        ><Info class="w-3.5 h-3.5"
                                    /></Button>
                                </div>
                            </div>

                            <p
                                v-if="!constantes.length"
                                class="rounded-lg border border-dashed px-4 py-5 text-sm text-muted-foreground text-center"
                            >
                                Aucune constante saisie.
                            </p>
                        </div>
                    </section>
                </aside>

                <!-- Colonne droite : contenu de la consultation -->
                <main class="space-y-5">
                    <section
                        v-if="!hasClinicalTemplate"
                        class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900"
                    >
                        <div class="flex items-center gap-2">
                            <span
                                class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0"
                            >
                                <NotebookPen class="w-4 h-4" />
                            </span>
                            <div>
                                <h2 class="text-base font-semibold leading-none">
                                    Modèle clinique requis
                                </h2>
                                <p class="text-sm text-muted-foreground mt-1">
                                    Aucun modèle publié n’est affecté à cette unité. La consultation
                                    ne peut pas être documentée avant sa configuration.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section
                        v-if="hasClinicalTemplate"
                        class="rounded-2xl border bg-card p-5 sm:p-6 space-y-5"
                    >
                        <div>
                            <h2 class="text-base font-semibold">{{ clinicalTemplate.name }}</h2>
                        </div>
                        <div
                            v-for="section in clinicalTemplate.sections"
                            :key="section.id"
                            class="space-y-4"
                        >
                            <div class="border-b pb-2">
                                <h3 class="text-sm font-semibold">{{ section.label }}</h3>
                                <p
                                    v-if="section.description"
                                    class="text-xs text-muted-foreground mt-1"
                                >
                                    {{ section.description }}
                                </p>
                            </div>
                            <Field v-for="field in section.fields" :key="field.id" :id="`clinical-field-${field.id}`">
                                <FieldLabel
                                    >{{ field.label
                                    }}<span v-if="field.is_required" class="text-destructive">
                                        *</span
                                    ><span v-if="field.unit" class="text-muted-foreground">
                                        ({{ field.unit }})</span
                                    ></FieldLabel
                                >
                                <Textarea
                                    v-if="field.field_type === 'long_text'"
                                    v-model="clinicalValues[field.id] as string"
                                    rows="4"
                                    :disabled="isConsultationLocked"
                                />
                                <Select
                                    v-else-if="field.field_type === 'single_choice'"
                                    v-model="clinicalValues[field.id] as string"
                                    :disabled="isConsultationLocked"
                                    ><SelectTrigger
                                        ><SelectValue
                                            placeholder="Choisir une valeur" /></SelectTrigger
                                    ><SelectContent
                                        ><SelectItem
                                            v-for="option in field.options"
                                            :key="option"
                                            :value="option"
                                            >{{ option }}</SelectItem
                                        ></SelectContent
                                    ></Select
                                >
                                <div
                                    v-else-if="field.field_type === 'multiple_choice'"
                                    class="flex flex-wrap gap-3"
                                >
                                    <label
                                        v-for="option in field.options"
                                        :key="option"
                                        class="flex items-center gap-2 text-sm"
                                        ><input
                                            v-model="clinicalValues[field.id]"
                                            type="checkbox"
                                            :value="option"
                                            :disabled="isConsultationLocked"
                                        />{{ option }}</label
                                    >
                                </div>
                                <label
                                    v-else-if="field.field_type === 'boolean'"
                                    class="flex items-center gap-2 text-sm"
                                    ><Switch
                                        :model-value="Boolean(clinicalValues[field.id])"
                                        :disabled="isConsultationLocked"
                                        @update:model-value="
                                            (value) => (clinicalValues[field.id] = value)
                                        "
                                    />
                                    Oui</label
                                >
                                <Input
                                    v-else
                                    v-model="clinicalValues[field.id] as string"
                                    :type="clinicalInputType(field.field_type)"
                                    :step="field.field_type === 'decimal' ? 'any' : undefined"
                                    :disabled="isConsultationLocked"
                                />
                                <FieldError v-if="clinicalValueErrors[field.id]">
                                    {{ clinicalValueErrors[field.id] }}
                                </FieldError>
                            </Field>
                        </div>
                    </section>

                    <section class="rounded-2xl border bg-card overflow-hidden">
                        <div class="px-5 py-4 border-b flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 min-w-0">
                                <span
                                    class="w-8 h-8 rounded-lg bg-violet-500/10 text-violet-600 flex items-center justify-center shrink-0"
                                >
                                    <Pill class="w-4 h-4" />
                                </span>
                                <div class="min-w-0">
                                    <h2 class="text-base font-semibold leading-none">
                                        Prescriptions
                                    </h2>
                                    <p class="text-sm text-muted-foreground mt-1 truncate">
                                        Médicaments prescrits pendant cette consultation
                                    </p>
                                </div>
                            </div>
                            <Button
                                v-if="!isConsultationLocked"
                                variant="outline"
                                class="gap-2 shrink-0"
                                @click="openPrescriptionDialog"
                                ><Pill class="w-4 h-4" /> Médicament</Button
                            >
                        </div>

                        <div class="p-3">
                            <div
                                v-if="consultationPrescriptions.length"
                                class="rounded-lg border divide-y"
                            >
                                <button
                                    v-for="prescription in consultationPrescriptions"
                                    :key="prescription.id"
                                    type="button"
                                    class="flex w-full items-center justify-between gap-3 px-3 py-3 text-left transition-colors hover:bg-muted/60"
                                    @click="openPrescriptionDetails(prescription)"
                                >
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium truncate">
                                            {{
                                                prescription.items
                                                    ?.map(
                                                        (item: any) =>
                                                            item.medication?.brand?.name ??
                                                            item.medication?.code ??
                                                            item.medication_name ??
                                                            'Médicament',
                                                    )
                                                    .join(', ') || 'Médicament prescrit'
                                            }}
                                        </p>
                                        <p class="mt-1 text-xs text-muted-foreground">
                                            Prescrite le {{ prescriptionDate(prescription) }}
                                        </p>
                                    </div>
                                    <Info class="w-4 h-4 shrink-0 text-violet-600" />
                                </button>
                            </div>
                            <p
                                v-else
                                class="rounded-lg border border-dashed px-3 py-3 text-sm text-muted-foreground"
                            >
                                Aucun médicament prescrit.
                            </p>
                        </div>
                    </section>

                    <section
                        v-if="
                            !isConsultationLocked ||
                            diagnosticOrderItems.length ||
                            laboratoryResults.length ||
                            validatedImagingReports.length
                        "
                        class="rounded-2xl border bg-card overflow-hidden"
                    >
                        <div class="px-5 py-4 border-b flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 min-w-0">
                                <span
                                    class="w-8 h-8 rounded-lg bg-cyan-500/10 text-cyan-600 flex items-center justify-center shrink-0"
                                >
                                    <ScanLine class="w-4 h-4" />
                                </span>
                                <div class="min-w-0">
                                    <h2 class="text-base font-semibold leading-none">
                                        Examens complémentaires
                                    </h2>
                                    <p class="text-sm text-muted-foreground mt-1 truncate">
                                        Biologie et imagerie prescrites pendant cette consultation
                                    </p>
                                </div>
                            </div>
                            <Button
                                v-if="!isConsultationLocked"
                                variant="outline"
                                class="gap-2 shrink-0"
                                @click="openExamDialog"
                                ><ScanLine class="w-4 h-4" /> Demander un examen</Button
                            >
                        </div>

                        <div class="p-5 space-y-5">
                            <section class="space-y-3">
                                <div>
                                    <h3 class="text-sm font-semibold">Demandés</h3>
                                    <p class="text-xs text-muted-foreground mt-1">
                                        Biologie et imagerie prescrites pendant la prise en charge
                                    </p>
                                </div>
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                    <div class="rounded-lg border divide-y">
                                        <div
                                            class="px-3 py-2 bg-muted/30 text-xs font-semibold uppercase tracking-wide text-muted-foreground"
                                        >
                                            Biologie
                                        </div>
                                        <div
                                            v-for="item in requestedLaboratoryItems"
                                            :key="item.id"
                                            class="w-full px-3 py-3 text-sm"
                                        >
                                                <span class="flex items-center gap-2 min-w-0"
                                                    ><FlaskConical
                                                        class="w-4 h-4 shrink-0 text-primary"
                                                    /><span class="truncate">{{
                                                        diagnosticItemLabel(item)
                                                    }}</span></span
                                                >
                                            <p
                                                class="mt-1 flex items-center gap-1 text-left text-[10px] pl-6 text-muted-foreground"
                                            >
                                            <Clock class="w-3 h-3" />
                                                {{ requestedExamDate(item) }}
                                            </p>
                                        </div>
                                        <p
                                            v-if="!requestedLaboratoryItems.length"
                                            class="px-3 py-3 text-sm text-muted-foreground"
                                        >
                                            Aucune demande.
                                        </p>
                                    </div>

                                    <div class="rounded-lg border divide-y">
                                        <div
                                            class="px-3 py-2 bg-muted/30 text-xs font-semibold uppercase tracking-wide text-muted-foreground"
                                        >
                                            Imagerie
                                        </div>
                                        <div
                                            v-for="item in requestedImagingItems"
                                            :key="item.id"
                                            class="w-full px-3 py-3 text-sm"
                                        >
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="flex items-center gap-2 min-w-0"
                                                    ><ScanLine
                                                        class="w-4 h-4 shrink-0 text-primary"
                                                    /><span class="truncate">{{
                                                        diagnosticItemLabel(item)
                                                    }}</span></span
                                                >
                                            </div>
                                            <p
                                                class="mt-1 flex items-center gap-1 text-left pl-6 text-[10px] text-muted-foreground"
                                            >
                                            <Clock class="w-2.5 h-2.5" />
                                                {{ requestedExamDate(item) }}
                                            </p>
                                        </div>
                                        <p
                                            v-if="!requestedImagingItems.length"
                                            class="px-3 py-3 text-sm text-muted-foreground"
                                        >
                                            Aucune demande.
                                        </p>
                                    </div>
                                </div>
                            </section>

                            <section class="border-t pt-5 space-y-3">
                                <div>
                                    <h3 class="text-sm font-semibold">Résultats disponibles</h3>
                                    <p class="text-xs text-muted-foreground mt-1">
                                        Résultats de biologie et comptes-rendus d’imagerie validés
                                    </p>
                                </div>
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                    <div class="rounded-lg border divide-y">
                                        <div
                                            class="px-3 py-2 bg-muted/30 text-xs font-semibold uppercase tracking-wide text-muted-foreground"
                                        >
                                            Biologie
                                        </div>
                                        <button
                                            v-for="laboratoryResult in laboratoryResults"
                                            :key="`lab-${laboratoryResult.id}`"
                                            type="button"
                                            class="w-full px-3 py-3 text-left text-sm hover:bg-muted/60 transition-colors"
                                            @click="
                                                router.push({
                                                    name: 'admin.laboratory.results.view',
                                                    params: {
                                                        orderItemId: laboratoryResult.order_item_id,
                                                    },
                                                })
                                            "
                                        >
                                            <span class="flex items-center gap-2 min-w-0"
                                                ><FlaskConical
                                                    class="w-4 h-4 shrink-0 text-primary"
                                                /><span class="truncate">{{
                                                    resultName(
                                                        laboratoryResult,
                                                        'Analyse biologique',
                                                    )
                                                }}</span></span
                                            >
                                            <span class="shrink-0 flex items-center gap-1 pl-6 text-[10px] text-muted-foreground">
                                            <Clock class="w-2.5 h-2.5" />
                                                {{
                                                resultDate(laboratoryResult)
                                            }}</span>
                                        </button>
                                        <p
                                            v-if="!laboratoryResults.length"
                                            class="px-3 py-3 text-sm text-muted-foreground"
                                        >
                                            Aucun résultat.
                                        </p>
                                    </div>

                                    <div class="rounded-lg border divide-y">
                                        <div
                                            class="px-3 py-2 bg-muted/30 text-xs font-semibold uppercase tracking-wide text-muted-foreground"
                                        >
                                            Imagerie
                                        </div>
                                        <button
                                            v-for="imagingReport in validatedImagingReports"
                                            :key="`imaging-${imagingReport.id}`"
                                            type="button"
                                            class="w-full px-3 py-3 text-left text-sm hover:bg-muted/60 transition-colors"
                                            @click="
                                                router.push({
                                                    name: 'admin.imaging.reports.view',
                                                    params: {
                                                        orderItemId: imagingReport.order_item_id,
                                                    },
                                                })
                                            "
                                        >
                                            <span class="flex items-center gap-2 min-w-0"
                                                ><ScanLine
                                                    class="w-4 h-4 shrink-0 text-primary"
                                                /><span class="truncate">{{
                                                    resultName(imagingReport, 'Examen d’imagerie')
                                                }}</span></span
                                            >
                                            <span class="shrink-0 flex items-center gap-1 pl-6 text-[10px] text-muted-foreground">
                                                <Clock class="w-2.5 h-2.5" />
                                                {{ resultDate(imagingReport) }}
                                            </span>
                                        </button>
                                        <p
                                            v-if="!validatedImagingReports.length"
                                            class="px-3 py-3 text-sm text-muted-foreground"
                                        >
                                            Aucun résultat.
                                        </p>
                                    </div>
                                </div>
                            </section>

                        </div>
                    </section>

                    <section class="rounded-2xl border bg-card overflow-hidden">
                        <div class="px-5 py-4 border-b flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 min-w-0">
                                <span
                                    class="w-8 h-8 rounded-lg bg-rose-500/10 text-rose-600 flex items-center justify-center shrink-0"
                                >
                                    <HeartPulse class="w-4 h-4" />
                                </span>
                                <div class="min-w-0">
                                    <h2 class="text-base font-semibold leading-none">Soins</h2>
                                    <p class="text-sm text-muted-foreground mt-1 truncate">
                                        Soins à réaliser pour ce patient
                                    </p>
                                </div>
                            </div>
                            <Button
                                v-if="canPlanCare && entry?.order?.visit?.id"
                                variant="outline"
                                class="gap-2 shrink-0"
                                @click="carePlanDialogOpen = true"
                            >
                                <CalendarPlus class="w-4 h-4" /> Programmer un soin
                            </Button>
                        </div>
                        <div class="p-5">
                            <div class="rounded-lg border divide-y">
                                <button
                                    v-for="care in careToDo"
                                    :key="care.id"
                                    type="button"
                                    class="w-full px-3 py-3 text-left hover:bg-muted/60 transition-colors"
                                    @click="openCareExecution(care)"
                                >
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <HeartPulse class="w-4 h-4 shrink-0 text-rose-600" />
                                            <span class="truncate text-sm font-medium">{{ careLabel(care) }}</span>
                                        </span>
                                        <span
                                            class="inline-flex shrink-0 rounded-full px-2 py-1 text-[10px] font-medium"
                                            :class="careStatusClasses[care.status]"
                                        >
                                            {{ careStatusLabels[care.status] }}
                                        </span>
                                    </div>
                                    <p class="mt-1 flex items-center gap-1 pl-6 text-[10px] text-muted-foreground">
                                        <Clock class="w-2.5 h-2.5" />
                                        {{ careDate(care) }}
                                    </p>
                                </button>
                                <p
                                    v-if="!careToDo.length"
                                    class="px-3 py-3 text-sm text-muted-foreground"
                                >
                                    Aucun soin à réaliser.
                                </p>
                            </div>
                        </div>
                    </section>

                    <div
                        v-if="!isConsultationLocked"
                        class="rounded-2xl border bg-card p-5 sm:p-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2"
                    >
                        <Button variant="outline" :disabled="saving" @click="saveDraft"
                            ><Save class="mr-2 w-4 h-4" /> Enregistrer le brouillon</Button
                        >
                        <Button
                            :disabled="
                                saving ||
                                !hasClinicalTemplate
                            "
                            @click="completeConsultation"
                            ><Check class="mr-2 w-4 h-4" /> Terminer la consultation</Button
                        >
                    </div>
                    <div
                        v-else
                        class="rounded-2xl border border-dashed bg-muted/40 p-5 text-sm text-muted-foreground"
                    >
                        Cette consultation est clôturée. Le dossier est consultable en lecture
                        seule.
                    </div>
                </main>
            </div>
        </div>

        <Dialog v-model:open="constanteDetailsDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Détails de la constante</DialogTitle>
                    <DialogDescription>
                        Informations de mesure et interprétation de la valeur enregistrée.
                    </DialogDescription>
                </DialogHeader>
                <div v-if="selectedConstante" class="space-y-4">
                    <div
                        class="flex items-center justify-between gap-3 rounded-lg border bg-muted/30 p-4"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold break-words">
                                {{
                                    activeConstantes.find(
                                        (c) => c.id === Number(selectedConstante?.constante_id),
                                    )?.name ?? 'Constante'
                                }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ constanteTakenAt(selectedConstante) }}
                            </p>
                        </div>
                        <span
                            class="text-xl font-bold"
                            :class="
                                constanteStatus(selectedConstante) === 'high'
                                    ? 'text-rose-700'
                                    : constanteStatus(selectedConstante) === 'low'
                                      ? 'text-blue-700'
                                      : constanteStatus(selectedConstante) === 'normal'
                                        ? 'text-emerald-700'
                                        : 'text-amber-700'
                            "
                        >
                            {{ selectedConstante.value
                            }}<span
                                v-if="selectedConstante.unit"
                                class="ml-1 text-sm font-medium"
                                >{{ selectedConstante.unit }}</span
                            >
                        </span>
                    </div>
                    <div class="grid gap-3 text-sm">
                        <div class="rounded-lg border px-3 py-2">
                            <span class="block text-xs text-muted-foreground">Statut</span>
                            <span class="font-medium">{{
                                constanteStatusLabel(selectedConstante)
                            }}</span>
                        </div>
                        <div class="rounded-lg border px-3 py-2">
                            <span class="block text-xs text-muted-foreground">Référence</span>
                            <span class="font-medium">{{
                                constanteReferenceLabel(selectedConstante)
                            }}</span>
                        </div>
                        <div class="rounded-lg border px-3 py-2">
                            <span class="block text-xs text-muted-foreground">Commentaire</span>
                            <span class="font-medium break-words">{{
                                selectedConstante.comment || 'Aucun commentaire'
                            }}</span>
                        </div>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="constanteDetailsDialogOpen = false"
                        >Fermer</Button
                    >
                    <Button
                        v-if="!isConsultationLocked"
                        variant="outline"
                        class="gap-1.5"
                        @click="editSelectedConstante"
                        ><Pencil class="w-3.5 h-3.5" /> Modifier</Button
                    >
                    <Button
                        v-if="!isConsultationLocked"
                        variant="destructive"
                        class="gap-1.5"
                        @click="removeSelectedConstante"
                        ><Trash2 class="w-3.5 h-3.5" /> Retirer</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="constanteDialogOpen">
            <DialogContent class="sm:max-w-md"
                ><DialogHeader
                    ><DialogTitle>{{
                        editingConstanteIndex === null
                            ? 'Ajouter une constante'
                            : 'Modifier une constante'
                    }}</DialogTitle
                    ><DialogDescription
                        >Saisissez une constante vitale pour cette consultation.</DialogDescription
                    ></DialogHeader
                >
                <div class="space-y-4">
                    <Field
                        ><FieldLabel>Constante</FieldLabel
                        ><Popover
                            ><PopoverTrigger as-child
                                ><Button
                                    variant="outline"
                                    type="button"
                                    class="w-full justify-between font-normal"
                                    :class="!newConstante.constante_id && 'text-muted-foreground'"
                                    ><span class="truncate">{{
                                        selectedOptionLabel(
                                            constanteOptions,
                                            newConstante.constante_id,
                                            'Choisir une constante',
                                        )
                                    }}</span></Button
                                ></PopoverTrigger
                            ><CustomSelect
                                :options="constanteOptions"
                                :model-value="newConstante.constante_id"
                                searchable
                                search-placeholder="Rechercher une constante..."
                                @update:model-value="
                                    (value) => (newConstante.constante_id = value as string)
                                " /></Popover></Field
                    ><Field
                        ><FieldLabel>Valeur</FieldLabel
                        ><Input v-model="newConstante.value" type="number" /></Field
                    ><Field
                        ><FieldLabel>Commentaire</FieldLabel
                        ><Textarea v-model="newConstante.comment" rows="3"
                    /></Field>
                </div>
                <DialogFooter
                    ><Button variant="outline" @click="constanteDialogOpen = false">Annuler</Button
                    ><Button :disabled="saving" @click="saveConstante"
                        >Enregistrer</Button
                    ></DialogFooter
                ></DialogContent
            >
        </Dialog>

        <Dialog v-model:open="medicalInfoDetailsDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Détails de l’information médicale</DialogTitle>
                    <DialogDescription>Valeur complète et actions disponibles.</DialogDescription>
                </DialogHeader>
                <div v-if="selectedMedicalInfoDetailsId !== null" class="space-y-4">
                    <div class="flex items-start gap-3 rounded-lg border bg-muted/30 p-4">
                        <ClipboardPlus class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                        <div class="min-w-0">
                            <p class="font-semibold break-words">
                                {{ selectedMedicalInfoDetails?.label ?? 'Information médicale' }}
                            </p>
                            <p class="mt-2 whitespace-pre-wrap break-words text-sm text-foreground">
                                {{
                                    Array.isArray(
                                        medicalInfoValues[selectedMedicalInfoDetailsId]?.value,
                                    )
                                        ? medicalInfoValues[
                                              selectedMedicalInfoDetailsId
                                          ]?.value.join(', ')
                                        : medicalInfoValues[selectedMedicalInfoDetailsId]?.value
                                }}
                            </p>
                        </div>
                    </div>
                    <div class="rounded-lg border px-3 py-2 text-sm">
                        <span class="block text-xs text-muted-foreground">Commentaire</span>
                        <span class="font-medium break-words">{{
                            medicalInfoValues[selectedMedicalInfoDetailsId]?.comment ||
                            'Aucun commentaire'
                        }}</span>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="medicalInfoDetailsDialogOpen = false"
                        >Fermer</Button
                    >
                    <Button
                        v-if="!isConsultationLocked"
                        variant="outline"
                        class="gap-1.5"
                        @click="editSelectedMedicalInfo"
                        ><Pencil class="w-3.5 h-3.5" /> Modifier</Button
                    >
                    <Button
                        v-if="!isConsultationLocked"
                        variant="destructive"
                        class="gap-1.5"
                        @click="removeSelectedMedicalInfo"
                        ><Trash2 class="w-3.5 h-3.5" /> Retirer</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="medicalInfoDialogOpen">
            <DialogContent class="sm:max-w-md"
                ><DialogHeader
                    ><DialogTitle>{{
                        editingMedicalInfoId === null
                            ? 'Ajouter une information médicale'
                            : 'Modifier une information médicale'
                    }}</DialogTitle
                    ><DialogDescription
                        >Ajoutez une information structurée au dossier de
                        consultation.</DialogDescription
                    ></DialogHeader
                >
                <div class="space-y-4">
                    <Field
                        ><FieldLabel>Information</FieldLabel
                        ><Popover
                            ><PopoverTrigger as-child
                                ><Button
                                    variant="outline"
                                    type="button"
                                    class="w-full justify-between font-normal"
                                    :class="
                                        !newMedicalInfo.medical_info_id && 'text-muted-foreground'
                                    "
                                    ><span class="truncate">{{
                                        selectedOptionLabel(
                                            medicalInfoOptions,
                                            newMedicalInfo.medical_info_id,
                                            'Choisir une information',
                                        )
                                    }}</span></Button
                                ></PopoverTrigger
                            ><CustomSelect
                                :options="medicalInfoOptions"
                                :model-value="newMedicalInfo.medical_info_id"
                                searchable
                                search-placeholder="Rechercher une information..."
                                @update:model-value="
                                    (value) => (newMedicalInfo.medical_info_id = value as string)
                                " /></Popover></Field
                    ><Field v-if="selectedMedicalInfo"
                        ><FieldLabel>Valeur</FieldLabel
                        ><Textarea
                            v-if="selectedMedicalInfo.type === 'long_text'"
                            v-model="newMedicalInfo.value"
                            rows="4" /><Select
                            v-else-if="selectedMedicalInfo.type === 'select'"
                            v-model="newMedicalInfo.value"
                            ><SelectTrigger
                                ><SelectValue placeholder="Choisir une valeur" /></SelectTrigger
                            ><SelectContent
                                ><SelectItem
                                    v-for="option in selectedMedicalInfo.options"
                                    :key="option"
                                    :value="option"
                                    >{{ option }}</SelectItem
                                ></SelectContent
                            ></Select
                        ><label
                            v-else-if="selectedMedicalInfo.type === 'boolean'"
                            class="flex items-center gap-2 text-sm"
                            ><Switch
                                :model-value="newMedicalInfo.value === 'true'"
                                @update:model-value="
                                    (checked) => (newMedicalInfo.value = checked ? 'true' : 'false')
                                "
                            />
                            Oui</label
                        ><Input
                            v-else
                            v-model="newMedicalInfo.value"
                            :type="
                                selectedMedicalInfo.type === 'number'
                                    ? 'number'
                                    : selectedMedicalInfo.type === 'date'
                                      ? 'date'
                                      : 'text'
                            " /></Field
                    ><Field
                        ><FieldLabel>Commentaire</FieldLabel
                        ><Textarea v-model="newMedicalInfo.comment" rows="3"
                    /></Field>
                </div>
                <DialogFooter
                    ><Button variant="outline" @click="medicalInfoDialogOpen = false"
                        >Annuler</Button
                    ><Button :disabled="saving" @click="addMedicalInfo"
                        >Enregistrer</Button
                    ></DialogFooter
                ></DialogContent
            >
        </Dialog>

        <Dialog v-model:open="prescriptionDetailsDialogOpen">
            <DialogContent class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Détails de la prescription</DialogTitle>
                    <DialogDescription>
                        Prescrite le
                        {{ selectedPrescription ? prescriptionDate(selectedPrescription) : '—' }}
                    </DialogDescription>
                </DialogHeader>
                <div v-if="selectedPrescription" class="rounded-lg border divide-y">
                    <div
                        v-for="item in selectedPrescription.items ?? []"
                        :key="item.id"
                        class="space-y-3 p-4"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <p class="font-semibold">
                                {{
                                    item.medication?.brand?.name ??
                                    item.medication?.code ??
                                    item.medication_name ??
                                    'Médicament'
                                }}
                            </p>
                            <span class="text-sm font-semibold text-primary"
                                >{{ item.quantity ?? '—' }} unité(s)</span
                            >
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 text-sm">
                            <div>
                                <span class="block text-xs text-muted-foreground">Dose</span
                                ><span class="font-medium">{{ item.dosage || '—' }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-muted-foreground">Posologie</span
                                ><span class="font-medium">{{ item.frequency || '—' }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-muted-foreground">Durée</span
                                ><span class="font-medium">{{ item.duration || '—' }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-muted-foreground">Instructions</span
                                ><span class="font-medium break-words">{{
                                    item.instructions || '—'
                                }}</span>
                            </div>
                        </div>
                    </div>
                    <p
                        v-if="!selectedPrescription.items?.length"
                        class="p-4 text-sm text-muted-foreground"
                    >
                        Aucun détail disponible.
                    </p>
                </div>
                <DialogFooter
                    ><Button variant="outline" @click="prescriptionDetailsDialogOpen = false"
                        >Fermer</Button
                    ></DialogFooter
                >
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="medicationCatalogDialogOpen">
            <DialogContent class="sm:max-w-3xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Choisir un médicament du centre</DialogTitle>
                    <DialogDescription
                        >Recherchez puis sélectionnez un médicament dans le
                        catalogue.</DialogDescription
                    >
                </DialogHeader>
                <div class="space-y-4">
                    <AdminListToolbar
                        v-model:search="medicationSearch"
                        placeholder="Nom, DCI, dose ou code..."
                        @search="searchMedications(1)"
                        @clear="searchMedications(1)"
                    />
                    <div class="overflow-hidden rounded-lg border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Médicament</TableHead>
                                    <TableHead>Présentation</TableHead>
                                    <TableHead>Tarif</TableHead>
                                    <TableHead class="text-right">Action</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="medicationSearchLoading"
                                    ><TableCell
                                        colspan="4"
                                        class="py-8 text-center text-sm text-muted-foreground"
                                        >Recherche en cours...</TableCell
                                    ></TableRow
                                >
                                <TableRow v-else-if="!medications.length"
                                    ><TableCell
                                        colspan="4"
                                        class="py-8 text-center text-sm text-muted-foreground"
                                        >Aucun médicament trouvé.</TableCell
                                    ></TableRow
                                >
                                <TableRow
                                    v-for="medication in medications"
                                    v-else
                                    :key="medication.id"
                                >
                                    <TableCell
                                        ><div>
                                            <p class="font-semibold">
                                                {{ medicationName(medication) }}
                                            </p>
                                            <p class="text-xs text-muted-foreground">
                                                {{ medication.code }}
                                            </p>
                                        </div></TableCell
                                    >
                                    <TableCell>{{
                                        medication.packagings?.[0]?.name ?? '—'
                                    }}</TableCell>
                                    <TableCell>{{
                                        medicationPrice(medication) !== null
                                            ? `${medicationPrice(medication)?.toFixed(2)} FCFA`
                                            : '—'
                                    }}</TableCell>
                                    <TableCell class="text-right"
                                        ><Button
                                            size="sm"
                                            class="gap-1.5"
                                            @click="selectMedication(medication)"
                                            ><Check class="w-3.5 h-3.5" /> Sélectionner</Button
                                        ></TableCell
                                    >
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                    <AdminServerPagination
                        :total="medicationTotal"
                        :current-page="medicationPage"
                        :last-page="medicationLastPage"
                        :per-page="20"
                        @page-change="(page) => searchMedications(page)"
                        @per-page-change="() => undefined"
                    />
                </div>
                <DialogFooter
                    ><Button variant="outline" @click="medicationCatalogDialogOpen = false"
                        >Fermer</Button
                    ></DialogFooter
                >
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="prescriptionDialogOpen">
            <DialogContent class="sm:max-w-3xl max-h-[90vh] overflow-y-auto">
                <DialogHeader
                    ><DialogTitle>{{
                        prescriptionMode === 'medication'
                            ? 'Prescrire un médicament'
                            : 'Demander un examen'
                    }}</DialogTitle
                    ><DialogDescription
                        >Le prescripteur est automatiquement l’utilisateur
                        connecté.</DialogDescription
                    ></DialogHeader
                >
                <Tabs v-model="prescriptionTab">
                    <TabsContent
                        v-if="prescriptionMode === 'medication'"
                        value="medication"
                        class="space-y-4 pt-4"
                    >
                        <div
                            class="flex items-center justify-between gap-4 rounded-xl border bg-muted/20 p-3"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-medium">Médicament du centre</p>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        medicationSource === 'catalog'
                                            ? 'Sélection dans le catalogue'
                                            : 'Saisie libre d’un autre médicament'
                                    }}
                                </p>
                            </div>
                            <Switch
                                :model-value="medicationSource === 'catalog'"
                                :aria-label="
                                    medicationSource === 'catalog'
                                        ? 'Médicament du centre activé'
                                        : 'Médicament du centre désactivé'
                                "
                                @update:model-value="
                                    (checked) =>
                                        (medicationSource = checked ? 'catalog' : 'external')
                                "
                            />
                        </div>

                        <template v-if="medicationSource === 'catalog'">
                            <div
                                v-if="medicationPrescription.medication_id"
                                class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <Pill class="h-4 w-4 shrink-0 text-violet-600" />
                                    <span class="truncate text-sm font-semibold">
                                        {{
                                            selectedMedication
                                                ? medicationName(selectedMedication)
                                                : 'Médicament sélectionné'
                                        }}
                                    </span>
                                </div>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="h-8 w-8 shrink-0"
                                    title="Modifier le médicament"
                                    aria-label="Modifier le médicament"
                                    @click="openMedicationCatalogDialog"
                                >
                                    <Pencil class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                            <Button
                                v-else
                                variant="outline"
                                class="w-full justify-center gap-2"
                                @click="openMedicationCatalogDialog"
                            >
                                <Pill class="h-4 w-4" /> Choisir dans le catalogue
                            </Button>
                        </template>

                        <div v-else class="space-y-3">
                            <Field
                                ><FieldLabel>Médicament à prescrire</FieldLabel
                                ><Input
                                    v-model="medicationPrescription.medication_name"
                                    placeholder="Nom commercial, DCI, dose ou présentation..."
                            /></Field>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <Field
                                ><FieldLabel>Quantité</FieldLabel
                                ><Input
                                    v-model="medicationPrescription.quantity"
                                    type="number"
                                    min="1" /></Field
                            ><Field
                                ><FieldLabel>Dose</FieldLabel
                                ><Input
                                    v-model="medicationPrescription.dosage"
                                    placeholder="Ex: 500 mg" /></Field
                            ><Field
                                ><FieldLabel>Posologie</FieldLabel
                                ><Input
                                    v-model="medicationPrescription.frequency"
                                    placeholder="Ex: 1 comprimé matin et soir"
                            /></Field>
                        </div>
                        <Field
                            ><FieldLabel>Durée</FieldLabel
                            ><Input
                                v-model="medicationPrescription.duration"
                                placeholder="Ex: 5 jours" /></Field
                        ><Field
                            ><FieldLabel>Instructions</FieldLabel
                            ><Textarea v-model="medicationPrescription.instructions" rows="3"
                        /></Field>
                    </TabsContent>
                    <TabsContent
                        v-if="prescriptionMode === 'exam'"
                        value="exam"
                        class="space-y-4 pt-4"
                        ><p class="text-sm text-muted-foreground">
                            Choisissez le type d’examen puis la prestation à demander.
                        </p>
                        <div class="rounded-xl border bg-muted/20 divide-y">
                            <div class="flex items-center justify-between gap-4 p-3">
                                <div class="flex items-center gap-2 min-w-0">
                                    <FlaskConical class="w-4 h-4 shrink-0 text-primary" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium">Analyse biologique</p>
                                        <p class="text-xs text-muted-foreground">
                                            Examens de laboratoire
                                        </p>
                                    </div>
                                </div>
                                <Switch
                                    :model-value="examType === 'laboratory'"
                                    aria-label="Activer les analyses biologiques"
                                    @update:model-value="
                                        (checked) => {
                                            if (checked) {
                                                examType = 'laboratory'
                                                diagnosticPrestationUnitId = ''
                                            }
                                        }
                                    "
                                />
                            </div>
                            <div class="flex items-center justify-between gap-4 p-3">
                                <div class="flex items-center gap-2 min-w-0">
                                    <ScanLine class="w-4 h-4 shrink-0 text-primary" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium">Imagerie</p>
                                        <p class="text-xs text-muted-foreground">
                                            Radiologie et examens d’imagerie
                                        </p>
                                    </div>
                                </div>
                                <Switch
                                    :model-value="examType === 'imaging'"
                                    aria-label="Activer l’imagerie"
                                    @update:model-value="
                                        (checked) => {
                                            if (checked) {
                                                examType = 'imaging'
                                                diagnosticPrestationUnitId = ''
                                            }
                                        }
                                    "
                                />
                            </div>
                        </div>
                        <Field
                            ><FieldLabel>Prestation</FieldLabel
                            ><Select v-model="diagnosticPrestationUnitId"
                                ><SelectTrigger
                                    ><SelectValue
                                        placeholder="Choisir une prestation" /></SelectTrigger
                                ><SelectContent
                                    ><SelectItem
                                        v-for="item in examPrestationUnits"
                                        :key="item.id"
                                        :value="String(item.id)"
                                        >{{ item.prestation?.name }} ·
                                        {{ item.unit?.name }}</SelectItem
                                    ></SelectContent
                                ></Select
                            ></Field
                        ></TabsContent
                    >
                </Tabs>
                <DialogFooter
                    ><Button variant="outline" @click="prescriptionDialogOpen = false"
                        >Annuler</Button
                    ><Button
                        v-if="prescriptionMode === 'medication'"
                        :disabled="
                            prescriptionLoading ||
                            (medicationSource === 'catalog'
                                ? !medicationPrescription.medication_id
                                : !medicationPrescription.medication_name.trim())
                        "
                        @click="createMedicationPrescription"
                        ><Pill class="mr-2 w-4 h-4" /> Prescrire</Button
                    ><Button
                        v-else
                        :disabled="prescriptionLoading || !diagnosticPrestationUnitId"
                        @click="createDiagnosticOrder"
                        ><FlaskConical class="mr-2 w-4 h-4" /> Créer la demande</Button
                    ></DialogFooter
                >
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
