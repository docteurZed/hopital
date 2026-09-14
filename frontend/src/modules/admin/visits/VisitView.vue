<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { AdminServerPagination, AdminWrapper } from '../components'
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
    Switch,
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
    Textarea,
} from '@/components'
import { useVisits, useOrders, usePrestationUnits, useUnits } from '@/composables'
import { useAuthStore } from '@/stores'
import type { OrderItem, Visits } from '@/types'
import {
    ORDER_ITEM_WORKFLOW_STATUS_LABELS,
    ORDER_STATUS_LABELS,
    VISIT_STATUS_LABELS,
    PermissionEnum,
} from '@/types'
import { BillingService } from '@/services'
import { BILLING_DOCUMENT_STATUS_LABELS, BILLING_STATUS_LABELS, type BillingRecord } from '@/types'
import { printBillingInvoice } from '@/lib/billing-print'
import { formatDate } from '@/lib/utils'
import { toast } from 'vue-sonner'
import {
    Plus,
    Trash2,
    Receipt,
    Ban,
    WalletCards,
    FileText,
    ShieldCheck,
    Printer,
    ClipboardList,
    ChevronsUpDown,
    PackageSearch,
    CircleAlert,
    Banknote,
    ArrowRight,
} from 'lucide-vue-next'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const visitId = computed(() => Number(route.params.id))
const { fetchVisit } = useVisits()
const { createOrder, validationErrors: orderValidationErrors } = useOrders()
const { fetchPrestationUnits, prestationUnits } = usePrestationUnits()
const { fetchActiveUnits, activeUnits } = useUnits()

const loading = ref(false)
const billingLoading = ref(false)
const destinationUnitId = ref('')
const orderItems = ref([{ prestationUnitId: '' }])
const selectedOrderItemIds = ref<number[]>([])
const billingValidationErrors = ref<Record<string, string[]>>({})
const cancelValidationErrors = ref<Record<string, string[]>>({})

const activeTab = ref('commandes')

const visit = ref<Visits | null>(null)
const billings = ref<BillingRecord[]>([])
const orderDialogOpen = ref(false)
const billingDialogOpen = ref(false)
const cancelDialogOpen = ref(false)
const billingToCancel = ref<BillingRecord | null>(null)
const cancellationReason = ref('')
const insuranceDialogOpen = ref(false)
const insuranceBilling = ref<BillingRecord | null>(null)
const selectedBillingInsuranceId = ref('')
const isVisitClosed = computed(() => ['completed', 'cancelled'].includes(visit.value?.status ?? ''))
const canCreateOrders = computed(() => auth.can(PermissionEnum.CREATE_VISITS))
const canViewBillings = computed(() => auth.can(PermissionEnum.VIEW_BILLINGS))
const canIssueBillings = computed(() => auth.can(PermissionEnum.CREATE_BILLINGS))
const canRecordPayments = computed(() => auth.can(PermissionEnum.RECORD_PAYMENTS))
const canCancelBillings = computed(() => auth.can(PermissionEnum.CANCEL_BILLINGS))
const ordersPage = ref(1)
const ordersPerPage = ref(10)
const billingsPage = ref(1)
const billingsPerPage = ref(10)
const unitOptions = computed(() =>
    activeUnits.value.map((u) => ({ value: String(u.id), label: u.name })),
)
const prestationUnitOptions = computed(() =>
    prestationUnits.value.map((item) => ({
        value: String(item.id),
        label: `${item.prestation?.name} (${item.unit?.name ?? 'Unité'})`,
    })),
)

function selectedLabel(
    options: { value: string | number; label: string }[],
    value: string | number,
    placeholder: string,
) {
    return options.find((option) => option.value === value)?.label ?? placeholder
}

// Commandes triées du plus récent au plus ancien
const sortedOrders = computed(() =>
    [...(visit.value?.orders ?? [])].sort(
        (a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime(),
    ),
)
const paginatedOrders = computed(() => {
    const start = (ordersPage.value - 1) * ordersPerPage.value
    return sortedOrders.value.slice(start, start + ordersPerPage.value)
})
const ordersLastPage = computed(() =>
    Math.max(1, Math.ceil(sortedOrders.value.length / ordersPerPage.value)),
)
const paginatedBillings = computed(() => {
    const start = (billingsPage.value - 1) * billingsPerPage.value
    return billings.value.slice(start, start + billingsPerPage.value)
})
const billingsLastPage = computed(() =>
    Math.max(1, Math.ceil(billings.value.length / billingsPerPage.value)),
)

// Indicateurs rapides affichés sous l'entête
const activeBillings = computed(() => billings.value.filter((b) => b.status !== 'cancelled'))
const totalBilledAmount = computed(() =>
    activeBillings.value.reduce((sum, b) => sum + b.total_amount, 0),
)
const totalBalanceDue = computed(() =>
    activeBillings.value.reduce((sum, b) => sum + b.balance_due, 0),
)
const ordersCount = computed(() => visit.value?.orders?.length ?? 0)

// Assurances actives et valides du patient, utilisables pour regler une facture
const activeInsurances = computed(() => {
    const insurances = visit.value?.patient?.insurances ?? []
    const today = new Date()
    return insurances.filter((insurance) => {
        if (!insurance.is_active) return false
        if (insurance.valid_from && new Date(insurance.valid_from) > today) return false
        if (insurance.valid_until && new Date(insurance.valid_until) < today) return false
        return true
    })
})

// Assurance active du patient, priorité à l'assurance principale
const primaryInsurance = computed(() => {
    const valid = activeInsurances.value
    return valid.find((insurance) => insurance.is_primary) ?? valid[0] ?? null
})

const insuranceSelectOptions = computed(() => [
    { value: '', label: 'Sans assurance (patient seul)' },
    ...activeInsurances.value.map((insurance) => ({
        value: String(insurance.id),
        label: `${insurance.insurance_name ?? 'Assurance'} - ${insurance.reference}`,
    })),
])

function openBillingDialog() {
    if (!canIssueBillings.value) {
        toast.error('Vous n’avez pas la permission d’émettre une facture.')
        return
    }
    if (isVisitClosed.value) {
        toast.error('Impossible d’émettre une facture pour une admission terminée ou annulée.')
        return
    }
    selectedBillingInsuranceId.value = primaryInsurance.value
        ? String(primaryInsurance.value.id)
        : ''
    billingValidationErrors.value = {}
    billingDialogOpen.value = true
}

function isItemBillable(item: OrderItem) {
    return (
        (item.billing_status == null || item.billing_status === undefined) &&
        item.workflow_status !== 'cancelled' &&
        (item.prescription_item ? Boolean(item.prescription_item.medication_id) : item.prestation_unit?.has_price !== false)
    )
}

function orderItemLabel(item: OrderItem) {
    if (item.prescription_item) {
        return [
            item.prescription_item.medication?.brand?.name,
            item.prescription_item.medication?.dci?.name,
            item.prescription_item.medication_name,
            item.prescription_item.dosage,
        ].filter(Boolean).join(' ') || 'Médicament prescrit'
    }

    return item.prestation_unit?.prestation?.name ?? 'Prestation inconnue'
}

function orderItemUnitLabel(item: OrderItem) {
    if (item.prescription_item) return 'Pharmacie'
    return item.prestation_unit?.unit?.name ?? 'Unité inconnue'
}

function orderItemModule(item: OrderItem) {
    if (item.prescription_item) return 'pharmacy'
    return item.prestation_unit?.prestation?.module_type ?? null
}

function canViewOrderItem(item: OrderItem): boolean {
    const permissionByModule: Record<string, string> = {
        consultation: PermissionEnum.VIEW_CONSULTATIONS,
        laboratory: PermissionEnum.VIEW_LABORATORY,
        imaging: PermissionEnum.VIEW_IMAGING,
        care: PermissionEnum.VIEW_CARE,
        hospitalization: PermissionEnum.VIEW_HOSPITALIZATIONS,
        pharmacy: PermissionEnum.VIEW_PHARMACY_STOCK,
    }

    const permission = permissionByModule[orderItemModule(item) ?? '']
    return permission ? auth.can(permission) : false
}

function orderItemActionLabel(item: OrderItem) {
    if (!canViewOrderItem(item)) return null
    const module = orderItemModule(item)
    if (module === 'consultation') return 'Voir consultation'
    if (module === 'laboratory') return item.workflow_status === 'ready' ? 'Prélever' : 'Voir analyse'
    if (module === 'imaging') return 'Voir imagerie'
    if (module === 'care') return 'Voir soin'
    if (module === 'hospitalization') return 'Voir séjour'
    if (module === 'pharmacy') return 'Voir pharmacie'
    return null
}

function openOrderItem(item: OrderItem) {
    const module = orderItemModule(item)
    if (module === 'consultation') router.push({ name: 'admin.consultations.execute', params: { orderItemId: item.id } })
    else if (module === 'laboratory') router.push({ name: item.workflow_status === 'ready' ? 'admin.laboratory.collection' : 'admin.laboratory.execute', params: { orderItemId: item.id } })
    else if (module === 'imaging') router.push({ name: 'admin.imaging.execute', params: { orderItemId: item.id } })
    else if (module === 'care') router.push({ name: 'admin.care.execute', params: { orderItemId: item.id } })
    else if (module === 'hospitalization') router.push({ name: 'admin.hospitalizations.execute', params: { orderItemId: item.id } })
    else if (module === 'pharmacy') router.push({ name: 'admin.pharmacy.dispensations' })
}

// N'affiche dans le dialogue de facturation que les commandes ayant des items facturables
const billableOrderGroups = computed(() =>
    (visit.value?.orders ?? [])
        .map((order) => ({
            order,
            items: (order.items ?? []).filter(isItemBillable),
        }))
        .filter((group) => group.items.length > 0),
)

function isOrderFullySelected(items: OrderItem[]) {
    return items.length > 0 && items.every((item) => selectedOrderItemIds.value.includes(item.id))
}

function toggleOrderSelection(items: OrderItem[]) {
    if (isOrderFullySelected(items)) {
        const ids = new Set(items.map((item) => item.id))
        selectedOrderItemIds.value = selectedOrderItemIds.value.filter((id) => !ids.has(id))
        return
    }
    selectedOrderItemIds.value = Array.from(
        new Set([...selectedOrderItemIds.value, ...items.map((item) => item.id)]),
    )
}

watch(destinationUnitId, (unitId) => {
    orderItems.value = [{ prestationUnitId: '' }]
    fetchPrestationUnits({
        page: 1,
        per_page: 100,
        unit_id: unitId ? Number(unitId) : null,
        priced_only: true,
    })
})

function openOrderDialog() {
    if (isVisitClosed.value) {
        toast.error('Impossible d’ajouter une commande à une admission terminée ou annulée.')
        return
    }
    destinationUnitId.value = ''
    orderItems.value = [{ prestationUnitId: '' }]
    orderValidationErrors.value = {}
    orderDialogOpen.value = true
}

function addOrderItem() {
    orderItems.value.push({ prestationUnitId: '' })
}

function removeOrderItem(index: number) {
    if (orderItems.value.length === 1) return
    orderItems.value.splice(index, 1)
}

async function addOrder() {
    if (!canCreateOrders.value) {
        toast.error('Vous n’avez pas la permission d’ajouter une commande.')
        return
    }
    if (isVisitClosed.value) {
        toast.error('Impossible d’ajouter une commande à une admission terminée ou annulée.')
        return
    }
    if (!visit.value || orderItems.value.some((item) => !item.prestationUnitId)) {
        toast.error('Sélectionnez une prestation pour chaque item.')
        return
    }

    loading.value = true
    try {
        const order = await createOrder({
            visit_id: visit.value.id,
            unit_id: destinationUnitId.value ? Number(destinationUnitId.value) : null,
            items: orderItems.value.map((item) => ({
                prestation_unit_id: Number(item.prestationUnitId),
            })),
        })
        await loadVisit()
        orderDialogOpen.value = false
        destinationUnitId.value = ''
        orderItems.value = [{ prestationUnitId: '' }]
        if (order.items?.length) {
            try {
                if (!canIssueBillings.value) {
                    toast.success('Commande ajoutée à l’admission.')
                    await loadBilling()
                    return
                }
                let billing = await BillingService.generateBill({
                    visit_id: visit.value.id,
                    order_item_ids: order.items.map((item) => item.id),
                })
                billing = await BillingService.issueBill(billing.id)
                toast.success('Commande ajoutée et facture générée.')
                if (canRecordPayments.value) {
                    router.push({
                        name: 'admin.billing.payment.create',
                        params: { id: billing.id },
                    })
                } else {
                    toast.success('Commande ajoutée et facture générée.')
                }
            } catch (billingError: any) {
                toast.error(billingError?.message ?? 'Commande ajoutée, mais la facture n’a pas pu être générée.')
            }
        } else {
            toast.success('Commande ajoutée à l’admission.')
        }
        await loadBilling()
    } catch (e: any) {
        if (e?.status !== 422) {
            toast.error('Erreur lors de la création de la commande.')
        }
    } finally {
        loading.value = false
    }
}

function billingItemFor(orderItemId: number) {
    for (const currentBilling of billings.value) {
        const item = currentBilling.items?.find(
            (billingItem) => billingItem.order_item_id === orderItemId,
        )
        if (item) return item
    }
    return null
}

async function loadBilling() {
    if (!visit.value || !canViewBillings.value) {
        billings.value = []
        return
    }

    const response = await BillingService.getBills({
        visit_id: visit.value.id,
        per_page: 100,
        page: 1,
    })
    billings.value = response.data
    billingsPage.value = 1
}

function toggleOrderItem(orderItemId: number) {
    if (selectedOrderItemIds.value.includes(orderItemId)) {
        selectedOrderItemIds.value = selectedOrderItemIds.value.filter((id) => id !== orderItemId)
        return
    }

    selectedOrderItemIds.value.push(orderItemId)
}

// Total estimé des éléments sélectionnés dans le dialogue de facturation
const selectedItemsPreview = computed(() => {
    const all = billableOrderGroups.value.flatMap((group) => group.items)
    return all.filter((item) => selectedOrderItemIds.value.includes(item.id))
})

async function billSelectedItems() {
    if (!canIssueBillings.value) {
        toast.error('Vous n’avez pas la permission d’émettre une facture.')
        return
    }
    if (isVisitClosed.value) {
        toast.error('Impossible d’émettre une facture pour une admission terminée ou annulée.')
        return
    }
    if (!visit.value) return
    if (!selectedOrderItemIds.value.length) {
        toast.error('Sélectionnez au moins un élément à facturer.')
        return
    }

    billingLoading.value = true
    billingValidationErrors.value = {}
    try {
        let generatedBilling = await BillingService.generateBill({
            visit_id: visit.value.id,
            insurance_id: selectedBillingInsuranceId.value
                ? Number(selectedBillingInsuranceId.value)
                : null,
            order_item_ids: selectedOrderItemIds.value,
        })
        if (generatedBilling.status === 'draft') {
            generatedBilling = await BillingService.issueBill(generatedBilling.id)
        }
        selectedOrderItemIds.value = []
        billingDialogOpen.value = false
        await loadVisit()
        await loadBilling()
        toast.success(`Facture ${generatedBilling.reference} mise à jour avec succès.`)
    } catch (e: any) {
        if (e?.status === 422) {
            billingValidationErrors.value = e.errors ?? {}
        } else {
            toast.error('Erreur lors de la facturation de l’élément.')
        }
    } finally {
        billingLoading.value = false
    }
}

function openBillingPayment(billing: BillingRecord) {
    if (!canRecordPayments.value) {
        toast.error('Vous n’avez pas la permission d’encaisser un paiement.')
        return
    }
    router.push({
        name: 'admin.billing.payment.create',
        params: { id: billing.id },
    })
}

function openCancelDialog(billing: BillingRecord) {
    if (!canCancelBillings.value) {
        toast.error('Vous n’avez pas la permission d’annuler une facture.')
        return
    }
    billingToCancel.value = billing
    cancellationReason.value = ''
    cancelValidationErrors.value = {}
    cancelDialogOpen.value = true
}

function openInsuranceDialog(billing: BillingRecord) {
    insuranceBilling.value = billing
    insuranceDialogOpen.value = true
}

const insuranceDialogItems = computed(() =>
    (insuranceBilling.value?.items ?? []).filter((item) => item.insurance_amount > 0),
)

function printInsuranceDialog() {
    window.print()
}

function printBilling(billing: BillingRecord) {
    const printed = printBillingInvoice({
        billing,
        visitReference: visit.value?.reference,
        patientName: visit.value?.patient?.full_name ?? billing.visit?.patient?.full_name,
        statusLabel: BILLING_DOCUMENT_STATUS_LABELS[billing.status],
        itemLabel,
    })

    if (!printed) {
        toast.error('Impossible d’ouvrir la fenêtre d’impression.')
    }
}

async function cancelBilling() {
    if (!billingToCancel.value || !cancellationReason.value.trim()) return
    billingLoading.value = true
    cancelValidationErrors.value = {}
    try {
        await BillingService.cancelBill(billingToCancel.value.id, {
            reason: cancellationReason.value.trim(),
        })
        cancelDialogOpen.value = false
        await loadVisit()
        await loadBilling()
        toast.success('Facture annulée avec succès.')
    } catch (e: any) {
        if (e?.status === 422) {
            cancelValidationErrors.value = e.errors ?? {}
        } else {
            toast.error("Impossible d'annuler la facture.")
        }
    } finally {
        billingLoading.value = false
    }
}

function billingStatusVariant(status: BillingRecord['status']) {
    if (status === 'cancelled') return 'destructive'
    if (status === 'issued') return 'secondary'
    if (status === 'partially_paid') return 'outline'
    return 'outline'
}

function itemLabel(item: NonNullable<BillingRecord['items']>[number]) {
    return (
        item.label ||
        item.order_item?.prescription_item?.medication_name ||
        item.order_item?.prescription_item?.medication?.brand?.name ||
        item.order_item?.prescription_item?.medication?.dci?.name ||
        item.order_item?.prestation_unit?.prestation?.name ||
        `Élément #${item.order_item_id}`
    )
}

// Affiche la base de calcul reelle de la prise en charge assurance (taux ou forfait)
function coverageDisplay(item: NonNullable<BillingRecord['items']>[number]) {
    if (item.coverage_type === 'percentage') {
        return item.coverage_value !== null ? `${item.coverage_value}%` : '—'
    }
    if (item.coverage_type === 'fixed_amount') {
        return item.coverage_value !== null ? `Forfait ${item.coverage_value.toFixed(2)}` : '—'
    }
    return '—'
}

async function loadVisit() {
    visit.value = await fetchVisit(visitId.value)
    ordersPage.value = 1
}

onMounted(async () => {
    await Promise.all([
        loadVisit(),
        fetchPrestationUnits({ per_page: 100, priced_only: true }),
        fetchActiveUnits(),
    ])
    await loadBilling()
})
</script>

<template>
    <AdminWrapper :title="`Admission ${visit?.reference ?? '#' + visitId}`">
        <div v-if="visit" class="space-y-5">
            <!-- ===================== HEADER ===================== -->
            <div class="relative overflow-hidden rounded-2xl border bg-card">
                <div class="h-16 bg-gradient-to-r from-primary/30 via-secondary/10 to-secondary/30"></div>
                <div class="px-6 pb-6 -mt-8">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                        <div class="flex items-end gap-4 min-w-0">
                            <div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center shrink-0">
                                <span class="text-lg font-bold text-primary uppercase">{{ visit.patient?.initials ?? '—' }}</span>
                            </div>
                            <div class="pb-1 min-w-0">
                                <h2 class="text-lg font-bold truncate">{{ visit.patient?.full_name ?? '—' }}</h2>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    <code class="text-xs bg-muted px-2 py-0.5 rounded font-mono text-muted-foreground">
                                        {{ visit.reference }}
                                    </code>
                                    <Badge :variant="visit.status === 'in_progress' ? 'default' : 'outline'">
                                        {{ VISIT_STATUS_LABELS[visit.status] }}
                                    </Badge>
                                </div>
                            </div>
                        </div>

                        <!-- Statut assurance : bloc dédié, lisible immédiatement -->
                        <div
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium shrink-0"
                            :class="primaryInsurance ? 'bg-emerald-50 text-emerald-700' : 'bg-muted text-muted-foreground'"
                        >
                            <ShieldCheck class="w-4 h-4 shrink-0" />
                            <span v-if="primaryInsurance">
                                Assuré · {{ primaryInsurance.insurance_name ?? primaryInsurance.reference }}
                            </span>
                            <span v-else>Patient sans assurance active</span>
                        </div>
                    </div>

                    <div class="text-sm text-muted-foreground mt-3 flex flex-wrap gap-x-6 gap-y-1">
                        <span>Arrivée le {{ visit.arrival_at ? formatDate(visit.arrival_at, true) : '—' }}</span>
                        <span v-if="visit.closed_at">Clôturée le {{ formatDate(visit.closed_at, true) }}</span>
                    </div>
                </div>
            </div>

            <!-- Bandeau clôture -->
            <div
                v-if="isVisitClosed"
                class="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
            >
                <CircleAlert class="w-4 h-4 shrink-0" />
                <span>
                    Cette admission est <strong>{{ visit.status === 'cancelled' ? 'annulée' : 'terminée' }}</strong>.
                    Vous ne pouvez plus ajouter de commande ni émettre de facture.
                </span>
            </div>

            <!-- ===================== INDICATEURS RAPIDES ===================== -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-xl border bg-card p-4 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <PackageSearch class="w-5 h-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">Commandes passées</p>
                        <p class="text-lg font-bold">{{ ordersCount }}</p>
                    </div>
                </div>

                <div class="rounded-xl border bg-card p-4 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-lg bg-accent text-accent-foreground flex items-center justify-center shrink-0">
                        <Receipt class="w-5 h-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">Montant total facturé</p>
                        <p class="text-lg font-bold">{{ totalBilledAmount.toFixed(2) }} FCFA</p>
                    </div>
                </div>

                <!-- KPI le plus actionnable : mis en évidence visuellement -->
                <div
                    class="rounded-xl border-2 p-4 flex items-center gap-3"
                    :class="totalBalanceDue > 0 ? 'border-amber-300 bg-amber-50' : 'border-emerald-200 bg-emerald-50'"
                >
                    <span
                        class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
                        :class="totalBalanceDue > 0 ? 'bg-amber-500/15 text-amber-700' : 'bg-emerald-500/15 text-emerald-700'"
                    >
                        <Banknote class="w-5 h-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs" :class="totalBalanceDue > 0 ? 'text-amber-700' : 'text-emerald-700'">
                            Reste à encaisser
                        </p>
                        <p class="text-lg font-bold" :class="totalBalanceDue > 0 ? 'text-amber-800' : 'text-emerald-800'">
                            {{ totalBalanceDue.toFixed(2) }} FCFA
                        </p>
                    </div>
                </div>
            </div>

            <!-- ===================== ONGLETS ===================== -->
            <Tabs v-model="activeTab" class="w-full">
                <TabsList class="h-10 w-full justify-start overflow-x-auto">
                    <TabsTrigger value="commandes" class="cursor-pointer gap-2">
                        <ClipboardList class="w-4 h-4" /> Commandes
                    </TabsTrigger>
                    <TabsTrigger v-if="canViewBillings" value="facturation" class="cursor-pointer gap-2">
                        <Receipt class="w-4 h-4" /> Facturation
                    </TabsTrigger>
                </TabsList>

                <!-- ----------- ONGLET COMMANDES ----------- -->
                <TabsContent value="commandes" class="mt-4">
                    <div class="rounded-2xl border bg-card p-6 space-y-4">
                        <div class="flex items-center justify-between gap-3 flex-wrap">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                    <ClipboardList class="w-4 h-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-semibold leading-none">Commandes</h3>
                                    <p class="text-xs text-muted-foreground mt-1">
                                        Prestations demandées pour cette admission
                                    </p>
                                </div>
                            </div>
                            <Button v-if="!isVisitClosed && canCreateOrders" size="sm" class="gap-2" @click="openOrderDialog">
                                <Plus class="w-4 h-4" /> Nouvelle commande
                            </Button>
                        </div>

                        <div
                            v-if="!visit.orders?.length"
                            class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center"
                        >
                            Aucune commande pour cette admission.
                        </div>

                        <div v-else class="space-y-4">
                            <div v-for="order in paginatedOrders" :key="order.id" class="rounded-xl border p-4 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-sm">{{ order.reference }}</p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ order.items?.length ?? 0 }} élément(s)
                                        </p>
                                    </div>
                                    <Badge variant="outline">{{ ORDER_STATUS_LABELS[order.status] }}</Badge>
                                </div>

                                <div class="space-y-2 border-t pt-3">
                                    <div
                                        v-for="item in order.items ?? []"
                                        :key="item.id"
                                        class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-muted/40 px-3 py-2.5"
                                    >
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-8 h-8 rounded-lg bg-background flex items-center justify-center shrink-0">
                                                <ClipboardList class="w-4 h-4 text-muted-foreground" />
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-medium truncate">{{ orderItemLabel(item) }}</p>
                                                <p class="text-xs text-muted-foreground">{{ orderItemUnitLabel(item) }}</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 text-sm shrink-0 flex-wrap justify-end">
                                            <Badge variant="outline">{{ ORDER_ITEM_WORKFLOW_STATUS_LABELS[item.workflow_status] }}</Badge>

                                            <!-- Statut de facturation explicite -->
                                            <span
                                                v-if="billingItemFor(item.id)"
                                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                                                :class="billingItemFor(item.id)!.status === 'paid'
                                                    ? 'bg-emerald-100 text-emerald-700'
                                                    : 'bg-sky-100 text-sky-700'"
                                            >
                                                {{ billingItemFor(item.id)?.patient_amount?.toFixed(2) }} FCFA
                                                · {{ BILLING_STATUS_LABELS[billingItemFor(item.id)!.status] }}
                                            </span>
                                            <span v-else class="text-xs text-muted-foreground italic">Non facturé</span>

                                            <Button v-if="orderItemActionLabel(item)" variant="ghost" size="sm" @click="openOrderItem(item)">
                                                {{ orderItemActionLabel(item) }}
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <AdminServerPagination
                            :total="sortedOrders.length"
                            :current-page="ordersPage"
                            :last-page="ordersLastPage"
                            :per-page="ordersPerPage"
                            @page-change="(page) => (ordersPage = page)"
                            @per-page-change="
                                (perPage) => {
                                    ordersPerPage = perPage
                                    ordersPage = 1
                                }
                            "
                        />
                    </div>
                </TabsContent>

                <!-- ----------- ONGLET FACTURATION ----------- -->
                <TabsContent v-if="canViewBillings" value="facturation" class="mt-4">
                    <div class="rounded-2xl border bg-card p-6 space-y-4">
                        <div class="flex items-center justify-between gap-3 flex-wrap">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-accent text-accent-foreground flex items-center justify-center shrink-0">
                                    <Receipt class="w-4 h-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-semibold leading-none">Facturation</h3>
                                    <p class="text-xs text-muted-foreground mt-1">
                                        {{ selectedOrderItemIds.length }} élément(s) sélectionné(s)
                                    </p>
                                </div>
                            </div>
                            <Button v-if="!isVisitClosed && canIssueBillings" size="sm" class="gap-2" @click="openBillingDialog">
                                <Receipt class="w-4 h-4" /> Émettre facture
                            </Button>
                        </div>

                        <div
                            v-if="!billings.length"
                            class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center"
                        >
                            Aucune facture pour cette admission.
                        </div>

                        <div v-else class="space-y-3">
                            <div v-for="currentBilling in paginatedBillings" :key="currentBilling.id" class="rounded-xl border p-4 space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-sm">Facture {{ currentBilling.reference }}</p>
                                        <p class="text-xs text-muted-foreground mt-0.5">
                                            {{ currentBilling.items?.length ?? 0 }} élément(s) · Total {{ currentBilling.total_amount.toFixed(2) }} FCFA
                                        </p>
                                        <p v-if="currentBilling.insurance_amount > 0" class="text-xs text-muted-foreground">
                                            Assurance {{ currentBilling.insurance_amount.toFixed(2) }} FCFA · Patient {{ currentBilling.patient_amount.toFixed(2) }} FCFA
                                        </p>
                                    </div>
                                    <Badge :variant="billingStatusVariant(currentBilling.status)">
                                        {{ BILLING_DOCUMENT_STATUS_LABELS[currentBilling.status] }}
                                    </Badge>
                                </div>

                                <!-- Reste dû : mis en avant avec l'action principale -->
                                <div
                                    v-if="currentBilling.balance_due > 0 && currentBilling.status !== 'cancelled'"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2"
                                >
                                    <span class="text-sm text-amber-800">
                                        Reste à régler : <strong>{{ currentBilling.balance_due.toFixed(2) }} FCFA</strong>
                                    </span>
                                    <Button v-if="canRecordPayments" size="sm" @click="openBillingPayment(currentBilling)">
                                        <WalletCards class="mr-2 h-4 w-4" /> Encaisser un paiement
                                    </Button>
                                </div>

                                <!-- Actions secondaires -->
                                <div class="flex flex-wrap gap-1 border-t pt-2">
                                    <Button variant="ghost" size="sm" @click="printBilling(currentBilling)">
                                        <Printer class="mr-1.5 h-3.5 w-3.5" /> Imprimer
                                    </Button>
                                    <Button
                                        v-if="currentBilling.insurance_amount > 0 && currentBilling.status !== 'cancelled'"
                                        variant="ghost"
                                        size="sm"
                                        @click="openInsuranceDialog(currentBilling)"
                                    >
                                        <FileText class="mr-1.5 h-3.5 w-3.5" /> Bordereau assurance
                                    </Button>
                                    <Button
                                        v-if="canCancelBillings && currentBilling.paid_amount === 0 && currentBilling.status !== 'cancelled'"
                                        variant="ghost"
                                        size="sm"
                                        class="text-destructive hover:text-destructive ml-auto"
                                        @click="openCancelDialog(currentBilling)"
                                    >
                                        <Ban class="mr-1.5 h-3.5 w-3.5" /> Annuler la facture
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <AdminServerPagination
                            :total="billings.length"
                            :current-page="billingsPage"
                            :last-page="billingsLastPage"
                            :per-page="billingsPerPage"
                            @page-change="(page) => (billingsPage = page)"
                            @per-page-change="
                                (perPage) => {
                                    billingsPerPage = perPage
                                    billingsPage = 1
                                }
                            "
                        />
                    </div>
                </TabsContent>
            </Tabs>
        </div>

        <!-- ===================== DIALOG : NOUVELLE COMMANDE ===================== -->
        <Dialog v-model:open="orderDialogOpen">
            <DialogContent class="max-w-lg max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Nouvelle commande</DialogTitle>
                    <DialogDescription>Ajoutez une ou plusieurs prestations à cette admission.</DialogDescription>
                </DialogHeader>

                <!-- Rappel explicite du workflow, pour que l'utilisateur comprenne ce qui va se passer -->
                <div class="flex items-center gap-2 rounded-lg bg-accent px-3 py-2 text-xs text-accent-foreground">
                    <ArrowRight class="w-3.5 h-3.5 shrink-0" />
                    Une facture sera générée et émise automatiquement dès la création de cette commande.
                </div>

                <div class="space-y-4">
                    <Field>
                        <FieldLabel>Unité destination</FieldLabel>
                        <Popover>
                            <PopoverTrigger as-child>
                                <Button
                                    variant="outline"
                                    type="button"
                                    class="w-full justify-between font-normal"
                                    :class="!destinationUnitId && 'text-muted-foreground'"
                                >
                                    <span class="truncate">{{ selectedLabel(unitOptions, destinationUnitId, 'Unité') }}</span>
                                    <ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" />
                                </Button>
                            </PopoverTrigger>
                            <CustomSelect
                                :options="unitOptions"
                                :model-value="destinationUnitId"
                                searchable
                                search-placeholder="Rechercher une unité..."
                                @update:model-value="(value) => (destinationUnitId = value as string)"
                            />
                        </Popover>
                        <FieldError v-if="orderValidationErrors?.unit_id?.[0]">{{
                            orderValidationErrors.unit_id[0]
                        }}</FieldError>
                    </Field>

                    <div class="space-y-3">
                        <div v-for="(item, index) in orderItems" :key="index" class="flex flex-col sm:flex-row gap-2 items-end">
                            <Field class="flex-1 w-full">
                                <FieldLabel>Prestation {{ index + 1 }}</FieldLabel>
                                <Popover>
                                    <PopoverTrigger as-child>
                                        <Button
                                            variant="outline"
                                            type="button"
                                            class="w-full justify-between font-normal"
                                            :class="!item.prestationUnitId && 'text-muted-foreground'"
                                        >
                                            <span class="truncate">{{
                                                selectedLabel(prestationUnitOptions, item.prestationUnitId, 'Prestation')
                                            }}</span>
                                            <ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" />
                                        </Button>
                                    </PopoverTrigger>
                                    <CustomSelect
                                        :options="prestationUnitOptions"
                                        :model-value="item.prestationUnitId"
                                        searchable
                                        search-placeholder="Rechercher une prestation..."
                                        @update:model-value="(value) => (item.prestationUnitId = value as string)"
                                    />
                                </Popover>
                                <FieldError v-if="orderValidationErrors?.[`items.${index}.prestation_unit_id`]?.[0]">{{
                                    orderValidationErrors[`items.${index}.prestation_unit_id`]?.[0]
                                }}</FieldError>
                            </Field>
                            <Button
                                variant="ghost"
                                size="icon"
                                :disabled="orderItems.length === 1"
                                title="Retirer l'item"
                                @click="removeOrderItem(index)"
                            >
                                <Trash2 class="w-4 h-4" />
                            </Button>
                        </div>
                        <Button variant="outline" size="sm" class="gap-1" @click="addOrderItem">
                            <Plus class="w-4 h-4" /> Ajouter un item
                        </Button>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="orderDialogOpen = false">Fermer</Button>
                    <Button :disabled="loading" @click="addOrder">
                        {{ loading ? 'Création...' : 'Créer commande et facturer' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- ===================== DIALOG : ÉMISSION DE FACTURE ===================== -->
        <Dialog v-model:open="billingDialogOpen">
            <DialogContent class="max-w-2xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Émettre facture</DialogTitle>
                    <DialogDescription>Sélectionnez les éléments non encore facturés.</DialogDescription>
                </DialogHeader>

                <div class="space-y-4">
                    <Field>
                        <FieldLabel>Règlement prévu</FieldLabel>
                        <Popover>
                            <PopoverTrigger as-child>
                                <Button variant="outline" type="button" class="w-full justify-between font-normal">
                                    <span class="truncate">{{
                                        selectedLabel(insuranceSelectOptions, selectedBillingInsuranceId, 'Sans assurance (patient seul)')
                                    }}</span>
                                    <ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" />
                                </Button>
                            </PopoverTrigger>
                            <CustomSelect
                                :options="insuranceSelectOptions"
                                :model-value="selectedBillingInsuranceId"
                                searchable
                                search-placeholder="Rechercher une assurance..."
                                @update:model-value="(value) => (selectedBillingInsuranceId = value as string)"
                            />
                        </Popover>
                        <p class="text-xs text-muted-foreground">
                            La part patient sera calculée sur la base du prix restant après la prise en charge de l’assurance choisie.
                        </p>
                        <FieldError v-if="billingValidationErrors?.insurance_id?.[0]">{{
                            billingValidationErrors.insurance_id[0]
                        }}</FieldError>
                    </Field>

                    <FieldError
                        v-if="billingValidationErrors?.order_item_ids?.[0] || billingValidationErrors?.visit_id?.[0]"
                        class="block"
                    >{{
                        billingValidationErrors.order_item_ids?.[0] ?? billingValidationErrors.visit_id?.[0]
                    }}</FieldError>

                    <div
                        v-if="!billableOrderGroups.length"
                        class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
                    >
                        Aucun élément non facturé pour cette admission.
                    </div>

                    <div v-for="group in billableOrderGroups" :key="group.order.id" class="rounded-lg border p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold">{{ group.order.reference }}</p>
                            <Button variant="ghost" size="sm" @click="toggleOrderSelection(group.items)">
                                {{ isOrderFullySelected(group.items) ? 'Tout désélectionner' : 'Tout sélectionner' }}
                            </Button>
                        </div>
                        <label
                            v-for="item in group.items"
                            :key="item.id"
                            class="flex items-center gap-3 rounded-md px-2 py-2 hover:bg-muted/50"
                        >
                            <Switch :model-value="selectedOrderItemIds.includes(item.id)" @update:model-value="toggleOrderItem(item.id)" />
                            <span class="text-sm">{{ orderItemLabel(item) }} · {{ orderItemUnitLabel(item) }}</span>
                        </label>
                    </div>

                    <!-- Récapitulatif visible avant validation -->
                    <div
                        v-if="selectedItemsPreview.length"
                        class="rounded-lg bg-accent px-3 py-2 text-sm text-accent-foreground flex items-center justify-between"
                    >
                        <span>{{ selectedItemsPreview.length }} élément(s) seront facturés</span>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="billingDialogOpen = false">Fermer</Button>
                    <Button :disabled="billingLoading || !selectedOrderItemIds.length" @click="billSelectedItems">
                        {{ billingLoading ? 'Émission...' : 'Confirmer l’émission' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- ===================== DIALOG : ANNULATION DE FACTURE ===================== -->
        <Dialog v-model:open="cancelDialogOpen">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Annuler {{ billingToCancel?.reference }}</DialogTitle>
                    <DialogDescription>Le motif est obligatoire. Les éléments redeviendront facturables.</DialogDescription>
                </DialogHeader>
                <Field>
                    <FieldLabel>Motif</FieldLabel>
                    <Textarea v-model="cancellationReason" maxlength="500" rows="4" placeholder="Motif de l’annulation" />
                    <FieldError v-if="cancelValidationErrors?.reason?.[0]">{{
                        cancelValidationErrors.reason[0]
                    }}</FieldError>
                </Field>
                <DialogFooter>
                    <Button variant="outline" @click="cancelDialogOpen = false">Fermer</Button>
                    <Button
                        variant="destructive"
                        :disabled="billingLoading || !cancellationReason.trim()"
                        @click="cancelBilling"
                    >
                        Confirmer l’annulation
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- ===================== DIALOG : BORDEREAU ASSURANCE ===================== -->
        <Dialog v-model:open="insuranceDialogOpen">
            <DialogContent class="sm:max-w-3xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Bordereau assurance {{ insuranceBilling?.reference }}</DialogTitle>
                    <DialogDescription>Détail des montants pris en charge par l’assurance pour cette facture.</DialogDescription>
                </DialogHeader>
                <div class="space-y-3">
                    <div v-if="!insuranceDialogItems.length" class="text-sm text-muted-foreground">
                        Aucun élément couvert par une assurance sur cette facture.
                    </div>

                    <!-- Version cartes (lisible sur mobile) au lieu d'un tableau HTML brut -->
                    <div v-else class="space-y-2">
                        <div
                            v-for="item in insuranceDialogItems"
                            :key="item.id"
                            class="rounded-lg border p-3 grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs"
                        >
                            <div class="col-span-2 sm:col-span-4">
                                <span class="font-semibold text-sm">{{ itemLabel(item) }}</span>
                            </div>
                            <div>
                                <span class="block text-muted-foreground">Prix unitaire</span>
                                <span class="font-medium">{{ item.unit_price.toFixed(2) }} FCFA</span>
                            </div>
                            <div>
                                <span class="block text-muted-foreground">Prise en charge</span>
                                <span class="font-medium">{{ coverageDisplay(item) }}</span>
                            </div>
                            <div>
                                <span class="block text-muted-foreground">Part assurance</span>
                                <span class="font-medium text-emerald-700">{{ item.insurance_amount.toFixed(2) }} FCFA</span>
                            </div>
                            <div>
                                <span class="block text-muted-foreground">Part patient</span>
                                <span class="font-medium">{{ item.patient_amount.toFixed(2) }} FCFA</span>
                            </div>
                        </div>

                        <div class="rounded-lg bg-accent px-3 py-2 flex items-center justify-between text-sm font-semibold text-accent-foreground">
                            <span>Total</span>
                            <span>
                                Assurance {{ insuranceBilling?.insurance_amount.toFixed(2) }} FCFA · Patient {{ insuranceBilling?.patient_amount.toFixed(2) }} FCFA
                            </span>
                        </div>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="insuranceDialogOpen = false">Fermer</Button>
                    <Button :disabled="!insuranceDialogItems.length" @click="printInsuranceDialog">
                        <Printer class="mr-2 h-4 w-4" /> Imprimer
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <div v-if="!visit" class="rounded-2xl border bg-card p-8 text-sm text-muted-foreground">
            Chargement de l'admission...
        </div>
    </AdminWrapper>
</template>