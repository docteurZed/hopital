<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { AdminWrapper } from '../components'
import {
    Button,
    Field,
    FieldLabel,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components'
import { useAuthStore } from '@/stores'
import {
    BillingService,
    CareService,
    CashSessionService,
    ClinicalQueueService,
    ConsumablesService,
    ImagingService,
    LaboratoryService,
    MedicationsService,
    PatientsService,
    PharmacyService,
    VisitsService,
    ReportingService,
    UnitsService,
} from '@/services'
import { PermissionEnum } from '@/types'
import {
    Activity,
    AlertTriangle,
    Banknote,
    BedDouble,
    Building2,
    CalendarDays,
    ChevronRight,
    ClipboardList,
    FlaskConical,
    HeartPulse,
    Pill,
    PillBottle,
    Receipt,
    RefreshCw,
    Settings,
    ShieldCheck,
    Stethoscope,
    Users,
    WalletCards,
} from 'lucide-vue-next'

interface DashboardAction {
    label: string
    description: string
    routeName: string
    icon: any
    permission?: string | string[]
    domain: string
}

interface DashboardSection {
    title: string
    description: string
    actions: DashboardAction[]
}

interface OverviewCard {
    label: string
    value: string | number
    detail: string
    routeName: string
    icon: any
    domain: string
    percent?: number | null
    permission?: string | string[]
}

interface WorkloadCard {
    label: string
    value: number
    detail: string
    icon: any
    domain: string
    routeName: string
    permission?: string | string[]
}

const router = useRouter()
const auth = useAuthStore()
const loading = ref(false)

const patientStats = ref({ total: 0, has_insurance: 0, no_insurance: 0 })
const visitStats = ref({ total: 0, today_visits: 0, today_waiting_visits: 0 })
const billingStats = ref({ all: 0, draft: 0, issued: 0, paid: 0, cancelled: 0 })
const consultationQueueTotal = ref(0)
const labCollectionTotal = ref(0)
const labAnalysisTotal = ref(0)
const imagingStats = ref({ all: 0, pending: 0, validated: 0 })
const careStats = ref({ all: 0, planned: 0, started: 0, completed: 0, cancelled: 0 })
const prescriptionTotal = ref(0)
const dispensationTotal = ref(0)
const medicationStats = ref({ total: 0, active: 0, inactive: 0 })
const lowMedicationStockTotal = ref(0)
const consumableTotal = ref(0)
const lowConsumableStockTotal = ref(0)
const currentCashSession = ref<any>(null)
const loadErrors = ref<string[]>([])
const reportingOverview = ref<any>(null)
const reportingPeriod = ref('this_year')
const reportingUnitId = ref('all')
const reportingUnits = ref<Array<{ id: number; name: string }>>([])
const reportingLoading = ref(false)
const reportingPeriods = [
    { value: 'this_year', label: 'Cette année' },
    { value: 'this_month', label: 'Ce mois' },
    { value: 'this_week', label: 'Cette semaine' },
    { value: 'previous_month', label: 'Mois précédent' },
]

function can(permission?: string | string[]) {
    if (!permission) return true
    return Array.isArray(permission) ? auth.hasAny(permission) : auth.can(permission)
}

function percent(part: number, total: number) {
    if (!total) return 0
    return Math.round((part / total) * 100)
}

function formatMoney(value: number | null | undefined) {
    return Number(value ?? 0).toLocaleString('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    })
}

async function guarded(
    permission: string | string[] | undefined,
    label: string,
    loader: () => Promise<void>,
) {
    if (!can(permission)) return
    try {
        await loader()
    } catch {
        loadErrors.value.push(label)
    }
}

async function loadDashboard() {
    loading.value = true
    loadErrors.value = []

    await Promise.all([
        guarded(PermissionEnum.VIEW_PATIENTS, 'patients', async () => {
            const response = await PatientsService.getAll({ page: 1, per_page: 5 })
            patientStats.value = response.extra.stats ?? patientStats.value
        }),
        guarded(PermissionEnum.VIEW_VISITS, 'visites', async () => {
            const response = await VisitsService.getAll({ page: 1, per_page: 5 })
            visitStats.value = response.extra.stats ?? visitStats.value
        }),
        guarded(PermissionEnum.VIEW_CONSULTATIONS, 'consultations', async () => {
            const response = await ClinicalQueueService.getQueue('consultation', {
                page: 1,
                per_page: 5,
            })
            consultationQueueTotal.value = response.meta.total
        }),
        guarded(PermissionEnum.VIEW_LABORATORY, 'laboratoire', async () => {
            const [collectionResponse, analysisResponse] = await Promise.all([
                ClinicalQueueService.getQueue('laboratory', { page: 1, per_page: 5 }),
                LaboratoryService.getPendingResults({ page: 1, per_page: 5 }),
            ])
            labCollectionTotal.value = collectionResponse.meta.total
            labAnalysisTotal.value = analysisResponse.meta.total
        }),
        guarded(PermissionEnum.VIEW_IMAGING, 'imagerie', async () => {
            imagingStats.value = await ImagingService.getStats()
        }),
        guarded(PermissionEnum.VIEW_CARE, 'soins', async () => {
            careStats.value = await CareService.getStats()
        }),
        guarded(PermissionEnum.VIEW_BILLINGS, 'facturation', async () => {
            billingStats.value = await BillingService.getStats()
        }),
        guarded(PermissionEnum.MANAGE_CASH_SESSIONS, 'caisse', async () => {
            currentCashSession.value = await CashSessionService.getCurrent()
        }),
        guarded(PermissionEnum.VIEW_MEDICATIONS, 'médicaments', async () => {
            const response = await MedicationsService.getAll({ page: 1, per_page: 5 })
            medicationStats.value = response.extra.stats ?? medicationStats.value
        }),
        guarded(PermissionEnum.VIEW_PHARMACY_STOCK, 'stock médicaments', async () => {
            const response = await PharmacyService.getStocks({
                page: 1,
                per_page: 5,
                low_stock: 1,
            })
            lowMedicationStockTotal.value = response.meta.total
        }),
        guarded(PermissionEnum.VIEW_VISITS, 'prescriptions pharmacie', async () => {
            const [prescriptionResponse, dispensationResponse] = await Promise.all([
                PharmacyService.getPrescriptions({ page: 1, per_page: 5 }),
                PharmacyService.getDispensations({ page: 1, per_page: 5 }),
            ])
            prescriptionTotal.value = prescriptionResponse.meta.total
            dispensationTotal.value = dispensationResponse.meta.total
        }),
        guarded(PermissionEnum.VIEW_CONSUMABLES, 'consommables', async () => {
            const response = await ConsumablesService.getAll({ page: 1, per_page: 5 })
            consumableTotal.value = response.meta.total
        }),
        guarded(PermissionEnum.MANAGE_CONSUMABLE_STOCK, 'stock consommables', async () => {
            const response = await ConsumablesService.getStocks({
                page: 1,
                per_page: 5,
                low_stock: 1,
            })
            lowConsumableStockTotal.value = response.meta.total
        }),
        guarded(PermissionEnum.VIEW_SETTINGS, 'tendances', async () => {
            reportingLoading.value = true
            try {
                reportingUnits.value = await UnitsService.getActiveUnits()
                reportingOverview.value = await ReportingService.overview({
                    period: reportingPeriod.value,
                    unit_id: reportingUnitId.value === 'all' ? undefined : reportingUnitId.value,
                })
            } finally {
                reportingLoading.value = false
            }
        }),
    ])

    loading.value = false
}

function reloadReporting() {
    if (can(PermissionEnum.VIEW_SETTINGS)) loadDashboard()
}

watch([reportingPeriod, reportingUnitId], () => {
    if (can(PermissionEnum.VIEW_SETTINGS)) loadDashboard()
})

// --- Curated domain palette : same module = same color everywhere it appears ---
const domainPalette: Record<string, { text: string; bg: string; stroke: string; solid: string }> = {
    patients: { text: 'text-teal-700', bg: 'bg-teal-50', stroke: 'stroke-teal-600', solid: 'bg-teal-600' },
    visits: { text: 'text-blue-700', bg: 'bg-blue-50', stroke: 'stroke-blue-600', solid: 'bg-blue-600' },
    admission: { text: 'text-amber-700', bg: 'bg-amber-50', stroke: 'stroke-amber-600', solid: 'bg-amber-600' },
    consultations: { text: 'text-sky-700', bg: 'bg-sky-50', stroke: 'stroke-sky-600', solid: 'bg-sky-600' },
    laboratory: { text: 'text-emerald-700', bg: 'bg-emerald-50', stroke: 'stroke-emerald-600', solid: 'bg-emerald-600' },
    imaging: { text: 'text-cyan-700', bg: 'bg-cyan-50', stroke: 'stroke-cyan-600', solid: 'bg-cyan-600' },
    care: { text: 'text-rose-700', bg: 'bg-rose-50', stroke: 'stroke-rose-600', solid: 'bg-rose-600' },
    hospitalizations: { text: 'text-amber-700', bg: 'bg-amber-50', stroke: 'stroke-amber-600', solid: 'bg-amber-600' },
    billing: { text: 'text-violet-700', bg: 'bg-violet-50', stroke: 'stroke-violet-600', solid: 'bg-violet-600' },
    cash: { text: 'text-emerald-700', bg: 'bg-emerald-50', stroke: 'stroke-emerald-600', solid: 'bg-emerald-600' },
    pharmacy: { text: 'text-purple-700', bg: 'bg-purple-50', stroke: 'stroke-purple-600', solid: 'bg-purple-600' },
    medications: { text: 'text-purple-700', bg: 'bg-purple-50', stroke: 'stroke-purple-600', solid: 'bg-purple-600' },
    consumables: { text: 'text-orange-700', bg: 'bg-orange-50', stroke: 'stroke-orange-600', solid: 'bg-orange-600' },
    units: { text: 'text-blue-700', bg: 'bg-blue-50', stroke: 'stroke-blue-600', solid: 'bg-blue-600' },
    prestations: { text: 'text-slate-700', bg: 'bg-slate-100', stroke: 'stroke-slate-600', solid: 'bg-slate-600' },
    insurances: { text: 'text-lime-700', bg: 'bg-lime-50', stroke: 'stroke-lime-600', solid: 'bg-lime-600' },
    admin: { text: 'text-slate-700', bg: 'bg-slate-100', stroke: 'stroke-slate-600', solid: 'bg-slate-600' },
}

function palette(domain: string) {
    return domainPalette[domain] ?? domainPalette.admin!
}

function iconClasses(domain: string) {
    const p = palette(domain)!
    return `${p.text} ${p.bg}`
}

// --- Radial progress rings for overview cards ---
const RING_RADIUS = 20
const RING_CIRCUMFERENCE = 2 * Math.PI * RING_RADIUS

function ringOffset(value: number) {
    const clamped = Math.min(Math.max(value, 0), 100)
    return RING_CIRCUMFERENCE - (clamped / 100) * RING_CIRCUMFERENCE
}

// --- Smooth (Catmull-Rom → cubic Bézier) curve builder for the trend chart ---
type ChartPoint = [number, number]

function buildSmoothPath(points: ChartPoint[]) {
    if (!points.length) return ''
    if (points.length === 1) return `M ${points[0]![0]},${points[0]![1]}`
    let d = `M ${points[0]![0].toFixed(2)},${points[0]![1].toFixed(2)}`
    for (let i = 0; i < points.length - 1; i++) {
        const p0 = points[i === 0 ? i : i - 1]!
        const p1 = points[i]!
        const p2 = points[i + 1]!
        const p3 = points[i + 2 < points.length ? i + 2 : i + 1]!
        const cp1x = p1[0] + (p2[0] - p0[0]) / 6
        const cp1y = p1[1] + (p2[1] - p0[1]) / 6
        const cp2x = p2[0] - (p3[0] - p1[0]) / 6
        const cp2y = p2[1] - (p3[1] - p1[1]) / 6
        d += ` C ${cp1x.toFixed(2)},${cp1y.toFixed(2)} ${cp2x.toFixed(2)},${cp2y.toFixed(2)} ${p2[0].toFixed(2)},${p2[1].toFixed(2)}`
    }
    return d
}

const CHART_WIDTH = 280
const CHART_HEIGHT = 100

const monthlyTrends = computed(() => reportingOverview.value?.trends?.monthly ?? [])
const trendMax = computed(() =>
    Math.max(1, ...monthlyTrends.value.flatMap((month: any) => [month.patients, month.visits])),
)

function chartX(index: number | string) {
    return Number(index) * (CHART_WIDTH / Math.max(monthlyTrends.value.length - 1, 1))
}
function chartY(value: number | string) {
    return CHART_HEIGHT - (Number(value) / trendMax.value) * 90
}

function seriesPoints(key: 'patients' | 'visits'): ChartPoint[] {
    return monthlyTrends.value.map((month: any, index: number) => [chartX(index), chartY(month[key])])
}
function seriesLine(key: 'patients' | 'visits') {
    return buildSmoothPath(seriesPoints(key))
}
function seriesArea(key: 'patients' | 'visits') {
    const pts = seriesPoints(key)
    if (!pts.length) return ''
    const line = buildSmoothPath(pts)
    const firstX = pts[0]![0].toFixed(2)
    const lastX = pts[pts.length - 1]![0].toFixed(2)
    return `${line} L ${lastX},${CHART_HEIGHT} L ${firstX},${CHART_HEIGHT} Z`
}

const patientLine = computed(() => seriesLine('patients'))
const patientArea = computed(() => seriesArea('patients'))
const visitLine = computed(() => seriesLine('visits'))
const visitArea = computed(() => seriesArea('visits'))

const overviewCards = computed<OverviewCard[]>(() =>
    [
        {
            label: 'Patients',
            value: patientStats.value.total,
            detail: `${patientStats.value.has_insurance} assuré(s) · ${patientStats.value.no_insurance} sans assurance`,
            routeName: 'admin.patients',
            icon: Users,
            domain: 'patients',
            percent: percent(patientStats.value.has_insurance, patientStats.value.total),
            permission: PermissionEnum.VIEW_PATIENTS,
        },
        {
            label: 'Admissions',
            value: visitStats.value.total,
            detail: `${visitStats.value.today_visits} aujourd'hui · ${visitStats.value.today_waiting_visits} en attente`,
            routeName: 'admin.visits',
            icon: CalendarDays,
            domain: 'visits',
            percent: null,
            permission: PermissionEnum.VIEW_VISITS,
        },
        {
            label: 'Factures',
            value: billingStats.value.all,
            detail: `${billingStats.value.paid} payée(s) · ${billingStats.value.issued} à suivre`,
            routeName: 'admin.billing.bills',
            icon: Receipt,
            domain: 'billing',
            percent: percent(
                billingStats.value.paid,
                Math.max(billingStats.value.all - billingStats.value.cancelled, 0),
            ),
            permission: PermissionEnum.VIEW_BILLINGS,
        },
        {
            label: 'Imagerie',
            value: imagingStats.value.all,
            detail: `${imagingStats.value.pending} à valider`,
            routeName: 'admin.imaging.reports',
            icon: Activity,
            domain: 'imaging',
            percent: percent(imagingStats.value.validated, imagingStats.value.all),
            permission: PermissionEnum.VIEW_IMAGING,
        },
        {
            label: 'Soins',
            value: careStats.value.all,
            detail: `${careStats.value.completed} terminé(s) · ${careStats.value.started} en cours`,
            routeName: 'admin.care.executions',
            icon: HeartPulse,
            domain: 'care',
            percent: percent(
                careStats.value.completed,
                Math.max(careStats.value.all - careStats.value.cancelled, 0),
            ),
            permission: PermissionEnum.VIEW_CARE,
        },
        {
            label: 'Médicaments',
            value: medicationStats.value.total,
            detail: `${medicationStats.value.active} actif(s) · ${lowMedicationStockTotal.value} stock faible`,
            routeName: 'admin.medications',
            icon: Pill,
            domain: 'medications',
            percent: percent(medicationStats.value.active, medicationStats.value.total),
            permission: PermissionEnum.VIEW_MEDICATIONS,
        },
        {
            label: 'Consommables',
            value: consumableTotal.value,
            detail: `${lowConsumableStockTotal.value} en stock faible`,
            routeName: 'admin.pharmacy.consumables',
            icon: ClipboardList,
            domain: 'consumables',
            percent: null,
            permission: PermissionEnum.VIEW_CONSUMABLES,
        },
        {
            label: 'Prescriptions pharmacie',
            value: prescriptionTotal.value,
            detail: `${dispensationTotal.value} délivrance(s) effectuée(s)`,
            routeName: 'admin.pharmacy.dispensations',
            icon: PillBottle,
            domain: 'pharmacy',
            percent: null,
            permission: PermissionEnum.VIEW_VISITS,
        },
    ].filter((item) => can(item.permission)),
)

const workloadCards = computed<WorkloadCard[]>(() =>
    [
        {
            label: 'Consultations en file',
            value: consultationQueueTotal.value,
            detail: 'À prendre en charge',
            icon: Stethoscope,
            domain: 'consultations',
            routeName: 'admin.clinical.consultations.queue',
            permission: PermissionEnum.VIEW_CONSULTATIONS,
        },
        {
            label: 'Prélèvements à faire',
            value: labCollectionTotal.value,
            detail: 'Demandes labo en attente',
            icon: FlaskConical,
            domain: 'laboratory',
            routeName: 'admin.clinical.laboratory.queue',
            permission: PermissionEnum.VIEW_LABORATORY,
        },
        {
            label: 'Analyses à saisir',
            value: labAnalysisTotal.value,
            detail: 'Prélèvements déjà réalisés',
            icon: ClipboardList,
            domain: 'laboratory',
            routeName: 'admin.clinical.laboratory.analysis-queue',
            permission: PermissionEnum.VIEW_LABORATORY,
        },
        {
            label: 'Comptes-rendus imagerie',
            value: imagingStats.value.pending,
            detail: 'À valider',
            icon: Activity,
            domain: 'imaging',
            routeName: 'admin.imaging.reports',
            permission: PermissionEnum.VIEW_IMAGING,
        },
        {
            label: 'Soins en cours',
            value: careStats.value.started,
            detail: `${careStats.value.planned} planifié(s)`,
            icon: HeartPulse,
            domain: 'care',
            routeName: 'admin.care.executions',
            permission: PermissionEnum.VIEW_CARE,
        },
        {
            label: 'Factures à suivre',
            value: billingStats.value.issued,
            detail: `${billingStats.value.draft} brouillon(s)`,
            icon: WalletCards,
            domain: 'billing',
            routeName: 'admin.billing.bills',
            permission: PermissionEnum.VIEW_BILLINGS,
        },
        {
            label: 'Prescriptions pharmacie',
            value: prescriptionTotal.value,
            detail: `${dispensationTotal.value} délivrance(s)`,
            icon: PillBottle,
            domain: 'pharmacy',
            routeName: 'admin.pharmacy.dispensations',
            permission: PermissionEnum.VIEW_VISITS,
        },
        {
            label: 'Stocks faibles',
            value: lowMedicationStockTotal.value + lowConsumableStockTotal.value,
            detail: `${lowMedicationStockTotal.value} médicament(s) · ${lowConsumableStockTotal.value} consommable(s)`,
            icon: AlertTriangle,
            domain: 'consumables',
            routeName: 'admin.pharmacy.stocks',
            permission: [PermissionEnum.VIEW_PHARMACY_STOCK, PermissionEnum.MANAGE_CONSUMABLE_STOCK],
        },
    ].filter((item) => can(item.permission)),
)

const workloadMax = computed(() => Math.max(1, ...workloadCards.value.map((card) => card.value)))

const sections = computed<DashboardSection[]>(() =>
    [
        {
            title: 'Accueil patient',
            description: 'Admissions, passages et dossiers patients.',
            actions: [
                {
                    label: 'Patients',
                    description: 'Rechercher ou ouvrir un dossier patient.',
                    routeName: 'admin.patients',
                    icon: Users,
                    permission: PermissionEnum.VIEW_PATIENTS,
                    domain: 'patients',
                },
                {
                    label: 'Passages',
                    description: 'Suivre les admissions en cours.',
                    routeName: 'admin.visits',
                    icon: ClipboardList,
                    permission: PermissionEnum.VIEW_VISITS,
                    domain: 'visits',
                },
                {
                    label: 'Admission',
                    description: 'Créer une visite et les premières demandes.',
                    routeName: 'admin.admission',
                    icon: CalendarDays,
                    permission: [
                        PermissionEnum.CREATE_VISITS,
                        PermissionEnum.CASHIER_CREATE_VISITS,
                    ],
                    domain: 'admission',
                },
            ],
        },
        {
            title: 'Prise en charge',
            description: 'Files cliniques et exécution des actes.',
            actions: [
                {
                    label: 'Consultations',
                    description: 'Voir les consultations en attente ou en cours.',
                    routeName: 'admin.clinical.consultations.queue',
                    icon: Stethoscope,
                    permission: PermissionEnum.VIEW_CONSULTATIONS,
                    domain: 'consultations',
                },
                {
                    label: 'Laboratoire',
                    description: 'Prélever et suivre les analyses demandées.',
                    routeName: 'admin.clinical.laboratory.queue',
                    icon: FlaskConical,
                    permission: PermissionEnum.VIEW_LABORATORY,
                    domain: 'laboratory',
                },
                {
                    label: 'Imagerie',
                    description: 'Réaliser et consulter les examens d\u2019imagerie.',
                    routeName: 'admin.clinical.imaging.queue',
                    icon: Activity,
                    permission: PermissionEnum.VIEW_IMAGING,
                    domain: 'imaging',
                },
                {
                    label: 'Soins',
                    description: 'Exécuter les soins prescrits.',
                    routeName: 'admin.clinical.care.queue',
                    icon: HeartPulse,
                    permission: PermissionEnum.VIEW_CARE,
                    domain: 'care',
                },
                {
                    label: 'Hospitalisations',
                    description: 'Gérer les séjours hospitaliers.',
                    routeName: 'admin.clinical.hospitalizations.queue',
                    icon: BedDouble,
                    permission: PermissionEnum.VIEW_HOSPITALIZATIONS,
                    domain: 'hospitalizations',
                },
            ],
        },
        {
            title: 'Finance',
            description: 'Facturation, encaissement et caisse.',
            actions: [
                {
                    label: 'Factures',
                    description: 'Émettre, imprimer et suivre les factures.',
                    routeName: 'admin.billing.bills',
                    icon: Receipt,
                    permission: PermissionEnum.VIEW_BILLINGS,
                    domain: 'billing',
                },
                {
                    label: 'Caisse',
                    description: 'Ouvrir, clôturer et contrôler les recettes.',
                    routeName: 'admin.billing.cash-sessions',
                    icon: Banknote,
                    permission: PermissionEnum.MANAGE_CASH_SESSIONS,
                    domain: 'cash',
                },
            ],
        },
        {
            title: 'Pharmacie',
            description: 'Délivrances, médicaments et stocks.',
            actions: [
                {
                    label: 'Délivrances',
                    description: 'Servir les prescriptions payées et suivre les sorties.',
                    routeName: 'admin.pharmacy.dispensations',
                    icon: PillBottle,
                    permission: PermissionEnum.DISPENSE_MEDICATIONS,
                    domain: 'pharmacy',
                },
                {
                    label: 'Médicaments',
                    description: 'Catalogue des médicaments du centre.',
                    routeName: 'admin.medications',
                    icon: Pill,
                    permission: PermissionEnum.VIEW_MEDICATIONS,
                    domain: 'medications',
                },
                {
                    label: 'Stock médicaments',
                    description: 'Lots, prix et quantités disponibles.',
                    routeName: 'admin.pharmacy.stocks',
                    icon: ClipboardList,
                    permission: PermissionEnum.VIEW_PHARMACY_STOCK,
                    domain: 'consumables',
                },
            ],
        },
        {
            title: 'Administration',
            description: 'Paramétrage, équipes et référentiels.',
            actions: [
                {
                    label: 'Personnel',
                    description: 'Comptes, rôles et unités.',
                    routeName: 'admin.users',
                    icon: Users,
                    permission: PermissionEnum.VIEW_USERS,
                    domain: 'admin',
                },
                {
                    label: 'Unités',
                    description: 'Services cliniques et médico-techniques.',
                    routeName: 'admin.units',
                    icon: Building2,
                    permission: PermissionEnum.VIEW_UNITS,
                    domain: 'units',
                },
                {
                    label: 'Prestations',
                    description: 'Actes, tarifs et paramètres.',
                    routeName: 'admin.prestations',
                    icon: Settings,
                    permission: PermissionEnum.VIEW_PRESTATIONS,
                    domain: 'prestations',
                },
                {
                    label: 'Assurances',
                    description: 'Organismes et couvertures.',
                    routeName: 'admin.insurances',
                    icon: ShieldCheck,
                    permission: PermissionEnum.VIEW_INSURANCES,
                    domain: 'insurances',
                },
            ],
        },
    ]
        .map((section) => ({
            ...section,
            actions: section.actions.filter((action) => can(action.permission)),
        }))
        .filter((section) => section.actions.length > 0),
)

const visibleActionCount = computed(() =>
    sections.value.reduce((total, section) => total + section.actions.length, 0),
)

const greeting = computed(() => {
    const hour = new Date().getHours()
    if (hour < 12) return 'Bonjour'
    if (hour < 18) return 'Bon après-midi'
    return 'Bonsoir'
})

const initials = computed(() => {
    const name = auth.user?.full_name ?? auth.user?.email ?? '?'
    const parts = name.trim().split(/\s+/).filter(Boolean)
    if (parts.length === 0) return '?'
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase()
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
})

function go(routeName: string) {
    router.push({ name: routeName })
}

onMounted(loadDashboard)
</script>

<template>
    <AdminWrapper title="Tableau de bord">
        <template #actions>
            <Button variant="outline" :disabled="loading" @click="loadDashboard">
                <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': loading }" />
                Actualiser
            </Button>
        </template>

        <div class="space-y-6">
            <!-- Hero : bleu marine → turquoise, signature de la marque, filet ECG en clin d'œil au domaine -->
            <section
                class="relative overflow-hidden rounded-xl bg-gradient-to-br from-primary via-primary to-secondary p-6 sm:p-8 text-primary-foreground"
            >
                <svg
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-16 w-full opacity-[0.14]"
                    viewBox="0 0 400 60"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                >
                    <path
                        d="M0,32 L54,32 L64,10 L76,52 L86,32 L140,32 L150,16 L162,48 L172,32 L226,32 L236,10 L248,52 L258,32 L312,32 L322,16 L334,48 L344,32 L400,32"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        vector-effect="non-scaling-stroke"
                    />
                </svg>
                <div
                    class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-center gap-4">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary-foreground/15 text-base font-semibold ring-1 ring-primary-foreground/25"
                        >
                            {{ initials }}
                        </div>
                        <div>
                            <p class="text-sm text-primary-foreground/70">{{ greeting }}</p>
                            <h2 class="text-lg sm:text-xl font-semibold leading-tight">
                                {{ auth.user?.full_name ?? auth.user?.email ?? 'Utilisateur' }}
                            </h2>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-primary-foreground/15 px-3 py-1 text-xs font-medium ring-1 ring-primary-foreground/20"
                        >
                            {{ visibleActionCount }} module{{ visibleActionCount > 1 ? 's' : '' }}
                            accessible{{ visibleActionCount > 1 ? 's' : '' }}
                        </span>
                        <span
                            v-if="currentCashSession"
                            class="inline-flex items-center gap-1.5 rounded-full bg-primary-foreground/15 px-3 py-1 text-xs font-medium ring-1 ring-primary-foreground/20"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-300" />
                            Caisse ouverte · {{ formatMoney(currentCashSession.expected_amount) }}
                            XOF
                        </span>
                    </div>
                </div>
            </section>

            <p
                v-if="loadErrors.length"
                class="rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-sm text-destructive"
            >
                Certaines données n'ont pas pu être chargées ({{ loadErrors.join(', ') }}).
                Réessayez avec « Actualiser ».
            </p>

            <!-- Activité : la pièce visuelle forte du tableau de bord, courbes lissées + dégradés -->
            <section v-if="can(PermissionEnum.VIEW_SETTINGS)" class="rounded-2xl border bg-card p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-foreground">Activité</h2>
                        <p class="text-sm text-muted-foreground">
                            {{ reportingOverview?.period?.from ?? '—' }} au
                            {{ reportingOverview?.period?.to ?? '—' }}
                        </p>
                        <div class="mt-3 flex items-center gap-4 text-xs text-muted-foreground">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full bg-teal-600" /> Nouveaux patients
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full bg-blue-600" /> Admissions
                            </span>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <Field class="w-40">
                            <FieldLabel>Période</FieldLabel>
                            <Select v-model="reportingPeriod">
                                <SelectTrigger><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="period in reportingPeriods"
                                        :key="period.value"
                                        :value="period.value"
                                        >{{ period.label }}</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                        </Field>
                        <Field class="w-48">
                            <FieldLabel>Unité</FieldLabel>
                            <Select v-model="reportingUnitId">
                                <SelectTrigger
                                    ><SelectValue placeholder="Toutes les unités"
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Toutes les unités</SelectItem>
                                    <SelectItem
                                        v-for="unit in reportingUnits"
                                        :key="unit.id"
                                        :value="String(unit.id)"
                                        >{{ unit.name }}</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                        </Field>
                        <Button variant="ghost" size="icon" :disabled="reportingLoading" @click="reloadReporting">
                            <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': reportingLoading }" />
                        </Button>
                    </div>
                </div>

                <div v-if="reportingLoading" class="mt-5 h-48 animate-pulse rounded-lg bg-muted" />
                <div v-else-if="monthlyTrends.length" class="mt-4 animate-in fade-in duration-500">
                    <svg
                        viewBox="0 0 280 112"
                        class="h-48 w-full overflow-visible sm:h-56"
                        role="img"
                        aria-label="Courbes des nouveaux patients et des admissions"
                    >
                        <defs>
                            <linearGradient id="patientGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="currentColor" stop-opacity="0.32" class="text-teal-500" />
                                <stop offset="100%" stop-color="currentColor" stop-opacity="0" class="text-teal-500" />
                            </linearGradient>
                            <linearGradient id="visitGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="currentColor" stop-opacity="0.24" class="text-blue-500" />
                                <stop offset="100%" stop-color="currentColor" stop-opacity="0" class="text-blue-500" />
                            </linearGradient>
                        </defs>
                        <line
                            v-for="gridLine in [0, 25, 50, 75, 100]"
                            :key="gridLine"
                            x1="0"
                            :y1="gridLine"
                            x2="280"
                            :y2="gridLine"
                            stroke="currentColor"
                            class="text-border"
                            stroke-width="0.5"
                        />
                        <path :d="visitArea" fill="url(#visitGradient)" />
                        <path :d="patientArea" fill="url(#patientGradient)" />
                        <path
                            :d="visitLine"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            class="text-blue-600"
                            stroke-linecap="round"
                        />
                        <path
                            :d="patientLine"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            class="text-teal-600"
                            stroke-linecap="round"
                        />
                        <g v-for="(month, index) in monthlyTrends" :key="`patient-${month.label}`">
                            <circle :cx="chartX(index)" :cy="chartY(month.patients)" r="3" class="fill-teal-600">
                                <title>{{ month.label }} · {{ month.patients }} nouveau(x) patient(s)</title>
                            </circle>
                            <circle :cx="chartX(index)" :cy="chartY(month.visits)" r="3" class="fill-blue-600">
                                <title>{{ month.label }} · {{ month.visits }} admission(s)</title>
                            </circle>
                        </g>
                        <text
                            v-for="(month, index) in monthlyTrends"
                            :key="`label-${month.label}`"
                            :x="chartX(index)"
                            y="110"
                            text-anchor="middle"
                            class="fill-muted-foreground text-[8px]"
                        >
                            {{ month.label }}
                        </text>
                    </svg>
                </div>
                <p v-else class="mt-6 text-sm text-muted-foreground">Aucune donnée sur cette période.</p>
            </section>

            <!-- Vue d'ensemble : chiffres clés + anneau de progression là où un ratio a du sens -->
            <section v-if="overviewCards.length" class="space-y-3">
                <h2 class="text-base font-semibold text-foreground">Vue d’ensemble</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                    <button
                        v-for="card in overviewCards"
                        :key="card.label"
                        type="button"
                        class="group flex flex-col rounded-lg border bg-card p-4 text-left transition-colors hover:border-ring/40 hover:bg-accent/40"
                        @click="go(card.routeName)"
                    >
                        <div class="flex items-center justify-between">
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-lg"
                                :class="iconClasses(card.domain)"
                            >
                                <component :is="card.icon" class="h-4 w-4" />
                            </span>
                            <div v-if="card.percent !== null && card.percent !== undefined" class="relative h-11 w-11">
                                <svg viewBox="0 0 44 44" class="h-11 w-11 -rotate-90">
                                    <circle cx="22" cy="22" :r="RING_RADIUS" fill="none" stroke-width="4" class="stroke-muted" />
                                    <circle
                                        cx="22"
                                        cy="22"
                                        :r="RING_RADIUS"
                                        fill="none"
                                        stroke-width="4"
                                        stroke-linecap="round"
                                        :class="palette(card.domain).stroke"
                                        :stroke-dasharray="RING_CIRCUMFERENCE"
                                        :stroke-dashoffset="ringOffset(card.percent)"
                                        class="transition-all duration-700 ease-out"
                                    />
                                </svg>
                                <span class="absolute inset-0 flex items-center justify-center text-[10px] font-semibold text-foreground">
                                    {{ card.percent }}%
                                </span>
                            </div>
                            <ChevronRight
                                v-else
                                class="h-4 w-4 text-muted-foreground/50 transition-transform group-hover:translate-x-0.5 group-hover:text-muted-foreground"
                            />
                        </div>
                        <span v-if="loading" class="mt-3 h-7 w-12 animate-pulse rounded bg-muted" />
                        <p v-else class="mt-3 text-2xl font-bold tabular-nums text-foreground">
                            {{ card.value }}
                        </p>
                        <p class="text-sm font-medium text-foreground/90">{{ card.label }}</p>
                        <p class="text-xs text-muted-foreground">{{ card.detail }}</p>
                    </button>
                </div>
            </section>

            <!-- File d'attente : mini-graphique en barres, lisible d'un coup d'œil -->
            <section v-if="workloadCards.length" class="space-y-3">
                <h2 class="text-base font-semibold text-foreground">File d’attente</h2>
                <div class="rounded-lg border bg-card divide-y">
                    <button
                        v-for="card in workloadCards"
                        :key="card.label"
                        type="button"
                        class="flex w-full items-center gap-4 px-4 py-3 text-left transition-colors hover:bg-accent/40"
                        @click="go(card.routeName)"
                    >
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg"
                            :class="iconClasses(card.domain)"
                        >
                            <component :is="card.icon" class="h-4 w-4" />
                        </span>
                        <span class="w-40 shrink-0 sm:w-56">
                            <span class="block text-sm font-medium text-foreground/90">{{ card.label }}</span>
                            <span class="block text-xs text-muted-foreground">{{ card.detail }}</span>
                        </span>
                        <span class="hidden flex-1 sm:block">
                            <span class="block h-2 w-full overflow-hidden rounded-full bg-muted">
                                <span
                                    class="block h-full rounded-full transition-all duration-700 ease-out"
                                    :class="palette(card.domain).solid"
                                    :style="{ width: `${Math.max((card.value / workloadMax) * 100, card.value ? 4 : 0)}%` }"
                                />
                            </span>
                        </span>
                        <span v-if="loading" class="h-5 w-6 shrink-0 animate-pulse rounded bg-muted" />
                        <span v-else class="w-8 shrink-0 text-right text-lg font-bold tabular-nums text-foreground">
                            {{ card.value }}
                        </span>
                        <ChevronRight class="h-4 w-4 shrink-0 text-muted-foreground/50" />
                    </button>
                </div>
            </section>

            <!-- Navigation par parcours de soin -->
            <section v-for="section in sections" :key="section.title" class="space-y-3">
                <div>
                    <h2 class="text-base font-semibold text-foreground">{{ section.title }}</h2>
                    <p class="text-sm text-muted-foreground">{{ section.description }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                    <button
                        v-for="action in section.actions"
                        :key="action.routeName"
                        type="button"
                        class="group flex items-start gap-3 rounded-lg border bg-card p-4 text-left transition-colors hover:border-ring/40 hover:bg-accent/40"
                        @click="go(action.routeName)"
                    >
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg transition-transform duration-150 group-hover:scale-105"
                            :class="iconClasses(action.domain)"
                        >
                            <component :is="action.icon" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-foreground/90">{{ action.label }}</span>
                            <span class="block text-xs text-muted-foreground mt-0.5 leading-5">{{
                                action.description
                            }}</span>
                        </span>
                    </button>
                </div>
            </section>

            <section
                v-if="!sections.length"
                class="rounded-lg border border-dashed bg-card p-10 text-center"
            >
                <p class="text-sm font-medium text-foreground/90">
                    Aucun module accessible avec vos autorisations actuelles.
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Contactez un administrateur pour faire ajuster vos droits d’accès.
                </p>
            </section>LA page
        </div>
    </AdminWrapper>
</template>