<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Switch } from '@/components'
import { usePatients, usePrestationUnits, useVisits, useOrders } from '@/composables'
import { BillingService } from '@/services'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'
import { Plus, Search, Trash2, UserRound } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import type { OrderType } from '@/types'

type ModuleType = 'consultation' | 'laboratory' | 'imaging' | 'care'

const props = withDefaults(defineProps<{
    moduleType: ModuleType
    triggerLabel?: string
    patientId?: number | null
    patientName?: string | null
}>(), {
    triggerLabel: 'Nouveau',
    patientId: null,
    patientName: null,
})

const emit = defineEmits<{ created: [payload: { orderItemId: number; billingId?: number }] }>()

const PRESTATION_TYPE_BY_MODULE: Record<ModuleType, string> = {
    consultation: 'consultation',
    laboratory: 'laboratoire',
    imaging: 'imagerie',
    care: 'soin',
}

const ORDER_TYPE_BY_MODULE: Record<ModuleType, OrderType> = {
    consultation: 'CONSULTATION',
    laboratory: 'LAB',
    imaging: 'IMAGING',
    care: 'CARE',
}

const open = ref(false)
const submitting = ref(false)
const query = ref('')
const selectedPatientId = ref<number | null>(null)
const unitId = ref('')
const prestationUnitIds = ref<string[]>([''])

const { searchPatients, searching, searchResults } = usePatients()
const { fetchPatientContext, patientContext, loadingContext, createVisit } = useVisits()
const { prestationUnits, fetchPrestationUnits } = usePrestationUnits()
const { createOrder } = useOrders()
const auth = useAuthStore()

const availablePrestationUnits = computed(() => prestationUnits.value.filter(
    (item) => item.prestation?.type === PRESTATION_TYPE_BY_MODULE[props.moduleType],
))
const availableUnits = computed(() => {
    const seen = new Set<number>()
    return availablePrestationUnits.value
        .map((item) => item.unit)
        .filter((unit): unit is NonNullable<typeof unit> => Boolean(unit && !seen.has(unit.id) && seen.add(unit.id)))
})
const availableActs = computed(() => availablePrestationUnits.value.filter((item) => !unitId.value || item.unit?.id === Number(unitId.value)))
const selectedPatient = computed(() => patientContext.value?.patient ?? null)
const activeVisit = computed(() => patientContext.value?.active_visit ?? null)
const activeConsultationForUnit = computed(() =>
    activeVisit.value?.orders
        ?.flatMap((order) => order.items ?? [])
        .find((item) => {
            const moduleType = item.prestation_unit?.prestation?.module_type
            return moduleType === 'consultation'
                && ['ready', 'in_progress'].includes(item.workflow_status)
                && Number(item.order?.unit?.id) === Number(unitId.value)
        }) ?? null,
)

let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(query, (value) => {
    if (searchTimer) clearTimeout(searchTimer)
    searchTimer = setTimeout(() => searchPatients(value), 400)
})

function reset() {
    query.value = ''
    selectedPatientId.value = null
    unitId.value = ''
    prestationUnitIds.value = ['']
    patientContext.value = null
    searchResults.value = []
}

function openDialog() {
    reset()
    open.value = true
    fetchPrestationUnits({ page: 1, per_page: 100, priced_only: true })
    if (props.patientId) selectPatient(props.patientId)
}

async function selectPatient(patientId: number) {
    selectedPatientId.value = patientId
    try {
        await fetchPatientContext(patientId)
    } catch {
        toast.error('Impossible de charger le contexte du patient.')
    }
}

function backToSearch() {
    selectedPatientId.value = null
    patientContext.value = null
}

async function submit() {
    if (props.moduleType === 'consultation' && activeConsultationForUnit.value) {
        open.value = false
        emit('created', { orderItemId: activeConsultationForUnit.value.id })
        toast.success('La consultation en cours a été ouverte.')
        return
    }

    const selectedActIds = props.moduleType === 'consultation'
        ? availableActs.value.slice(0, 1).map((item) => item.id)
        : prestationUnitIds.value.filter(Boolean).map(Number)
    if (!selectedPatientId.value || !unitId.value || !selectedActIds.length) {
        toast.error(props.moduleType === 'consultation'
            ? 'Sélectionnez un patient et un service disposant d’une prestation de consultation.'
            : 'Sélectionnez un patient, un service et au moins un acte.')
        return
    }
    const acts = selectedActIds.map((id) => availableActs.value.find((item) => item.id === id)).filter(Boolean)
    if (acts.length !== selectedActIds.length) {
        toast.error('Un des actes sélectionnés n’est plus disponible dans ce service.')
        return
    }

    submitting.value = true
    try {
        let orderItemId: number | undefined
        let visitId: number | undefined
        let orderItemIds: number[] = []

        if (activeVisit.value) {
            const order = await createOrder({
                visit_id: activeVisit.value.id,
                unit_id: Number(unitId.value),
                type: ORDER_TYPE_BY_MODULE[props.moduleType],
                items: selectedActIds.map((prestation_unit_id) => ({ prestation_unit_id })),
            })
            orderItemId = order?.items?.[0]?.id
            orderItemIds = (order?.items ?? []).map((item) => item.id)
            visitId = activeVisit.value.id
        } else {
            const visit = await createVisit({
                patient_id: selectedPatientId.value,
                initial_orders: [{
                    destination_unit_id: Number(unitId.value),
                    type: ORDER_TYPE_BY_MODULE[props.moduleType],
                    items: selectedActIds.map((prestation_unit_id) => ({ prestation_unit_id })),
                }],
            })
            orderItemId = visit?.orders?.[0]?.items?.[0]?.id
            orderItemIds = (visit?.orders?.[0]?.items ?? []).map((item) => item.id)
            visitId = visit.id
        }

        if (!orderItemId) {
            toast.error('La demande a été créée mais aucun acte n’a pu être identifié.')
            return
        }

        let billingId: number | undefined
        let billingFailed = false
        if (visitId && orderItemIds.length && auth.can(PermissionEnum.CREATE_BILLINGS)) {
            try {
                const billing = await BillingService.generateBill({ visit_id: visitId, order_item_ids: orderItemIds })
                const issued = await BillingService.issueBill(billing.id)
                billingId = issued.id
            } catch {
                billingFailed = true
            }
        }

        toast.success(billingFailed
            ? 'Actes enregistrés, mais la facture n’a pas pu être générée.'
            : billingId
                ? 'Actes ajoutés et facture générée.'
                : (activeVisit.value ? 'Actes ajoutés à la visite en cours.' : 'Visite ouverte et actes enregistrés.'))
        open.value = false
        emit('created', { orderItemId, billingId })
    } catch (error: any) {
        const existingOrderItemId = Number(error?.errors?.order_item_id?.[0])
        if (props.moduleType === 'consultation' && existingOrderItemId > 0) {
            open.value = false
            emit('created', { orderItemId: existingOrderItemId })
            toast.success('La consultation en cours a été ouverte.')
            return
        }
        toast.error(error?.message ?? 'Impossible d’enregistrer cette demande.')
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <Button class="gap-2" @click="openDialog"><Plus class="w-4 h-4" /> {{ triggerLabel }}</Button>

    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ triggerLabel }}</DialogTitle>
                <DialogDescription>
                    Sélectionnez le patient et le service : si une visite est déjà en cours, la consultation y sera rattachée, sinon une visite sera ouverte automatiquement.
                </DialogDescription>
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

            <div v-else class="space-y-4">
                <div class="flex items-center justify-between rounded-lg bg-muted/40 p-3">
                    <div><p class="text-sm font-medium">{{ selectedPatient?.full_name ?? patientName }}</p><p class="text-xs text-muted-foreground">{{ selectedPatient?.reference }}</p></div>
                    <Button variant="ghost" size="sm" @click="backToSearch">Changer</Button>
                </div>

                <p v-if="loadingContext" class="text-sm text-muted-foreground">Vérification des visites en cours...</p>
                <p v-else-if="props.moduleType === 'consultation' && activeConsultationForUnit" class="text-sm text-emerald-600">Une consultation est déjà en cours dans ce service. Elle sera ouverte sans créer de doublon.</p>
                <p v-else-if="activeVisit" class="text-sm text-emerald-600">Visite en cours (#{{ activeVisit.id }}) : l’acte y sera rattaché directement.</p>
                <p v-else class="text-sm text-amber-600">Aucune visite active : une nouvelle visite sera ouverte automatiquement.</p>

                <Field>
                    <FieldLabel>Service</FieldLabel>
                    <Select v-model="unitId" @update:model-value="() => (prestationUnitIds = [''])">
                        <SelectTrigger><SelectValue placeholder="Choisir le service" /></SelectTrigger>
                        <SelectContent><SelectItem v-for="unit in availableUnits" :key="unit.id" :value="String(unit.id)">{{ unit.name }}</SelectItem></SelectContent>
                    </Select>
                </Field>

                <div v-if="unitId && props.moduleType !== 'consultation'" class="space-y-3">
                    <Field v-for="(_, index) in prestationUnitIds" :key="index">
                        <div class="flex gap-2"><div class="flex-1"><FieldLabel>Acte {{ index + 1 }}</FieldLabel><Select v-model="prestationUnitIds[index]"><SelectTrigger><SelectValue placeholder="Choisir un acte" /></SelectTrigger><SelectContent><SelectItem v-for="act in availableActs" :key="act.id" :value="String(act.id)" :disabled="prestationUnitIds.includes(String(act.id)) && prestationUnitIds[index] !== String(act.id)">{{ act.prestation?.name }}</SelectItem></SelectContent></Select></div><Button v-if="prestationUnitIds.length > 1" variant="ghost" size="icon" class="mt-6" title="Retirer cet acte" @click="prestationUnitIds.splice(index, 1)"><Trash2 class="w-4 h-4" /></Button></div>
                    </Field>
                    <Button v-if="prestationUnitIds.length < availableActs.length" variant="outline" size="sm" class="gap-2" @click="prestationUnitIds.push('')"><Plus class="w-4 h-4" /> Ajouter un acte</Button>
                </div>

                <p v-if="unitId && props.moduleType === 'consultation' && !availableActs.length" class="text-sm text-destructive">
                    Aucune prestation de consultation n’est configurée pour ce service.
                </p>
            </div>

            <DialogFooter>
                <Button variant="outline" @click="open = false">Annuler</Button>
                <Button :disabled="submitting || !selectedPatientId || (props.moduleType === 'consultation' && !activeConsultationForUnit && (!unitId || !availableActs.length)) || (props.moduleType !== 'consultation' && (!unitId || !prestationUnitIds.some(Boolean)))" @click="submit">{{ submitting ? 'Création...' : props.moduleType === 'consultation' && activeConsultationForUnit ? 'Ouvrir la consultation en cours' : props.moduleType === 'consultation' ? 'Créer la consultation' : 'Créer les actes' }}</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
