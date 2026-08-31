<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components'
import { usePatients, usePrestationUnits, useVisits, useOrders } from '@/composables'
import { Plus, Search, UserRound } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

type ModuleType = 'consultation' | 'laboratory' | 'imaging' | 'care'

const props = withDefaults(defineProps<{
    moduleType: ModuleType
    triggerLabel?: string
}>(), {
    triggerLabel: 'Nouveau',
})

const emit = defineEmits<{ created: [payload: { orderItemId: number }] }>()

const PRESTATION_TYPE_BY_MODULE: Record<ModuleType, string> = {
    consultation: 'consultation',
    laboratory: 'laboratoire',
    imaging: 'imagerie',
    care: 'soin',
}

const open = ref(false)
const submitting = ref(false)
const query = ref('')
const selectedPatientId = ref<number | null>(null)
const prestationUnitId = ref('')

const { searchPatients, searching, searchResults } = usePatients()
const { fetchPatientContext, patientContext, loadingContext, createVisit } = useVisits()
const { prestationUnits, fetchPrestationUnits } = usePrestationUnits()
const { createOrder } = useOrders()

const availablePrestationUnits = computed(() => prestationUnits.value.filter(
    (item) => item.prestation?.type === PRESTATION_TYPE_BY_MODULE[props.moduleType],
))
const selectedPatient = computed(() => patientContext.value?.patient ?? null)
const activeVisit = computed(() => patientContext.value?.active_visit ?? null)

let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(query, (value) => {
    if (searchTimer) clearTimeout(searchTimer)
    searchTimer = setTimeout(() => searchPatients(value), 400)
})

function reset() {
    query.value = ''
    selectedPatientId.value = null
    prestationUnitId.value = ''
    patientContext.value = null
    searchResults.value = []
}

function openDialog() {
    reset()
    open.value = true
    fetchPrestationUnits({ page: 1, per_page: 100, priced_only: true })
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
    if (!selectedPatientId.value || !prestationUnitId.value) {
        toast.error('Sélectionnez un patient et une prestation.')
        return
    }
    const prestationUnit = availablePrestationUnits.value.find((item) => item.id === Number(prestationUnitId.value))
    if (!prestationUnit) {
        toast.error('Prestation introuvable.')
        return
    }

    submitting.value = true
    try {
        let orderItemId: number | undefined

        if (activeVisit.value) {
            const order = await createOrder({
                visit_id: activeVisit.value.id,
                unit_id: prestationUnit.unit?.id ?? null,
                items: [{ prestation_unit_id: prestationUnit.id }],
            })
            orderItemId = order?.items?.[0]?.id
        } else {
            const visit = await createVisit({
                patient_id: selectedPatientId.value,
                initial_orders: [{ unit_id: prestationUnit.unit?.id ?? null, items: [{ prestation_unit_id: prestationUnit.id }] }],
            })
            orderItemId = visit?.orders?.[0]?.items?.[0]?.id
        }

        if (!orderItemId) {
            toast.error('La demande a été créée mais aucun acte n’a pu être identifié.')
            return
        }

        toast.success(activeVisit.value ? 'Acte ajouté à la visite en cours.' : 'Visite ouverte et acte enregistré.')
        open.value = false
        emit('created', { orderItemId })
    } catch (error: any) {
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
                    Sélectionnez le patient : si une visite est déjà en cours, l’acte y sera directement rattaché, sinon une visite sera ouverte automatiquement.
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
                    <div><p class="text-sm font-medium">{{ selectedPatient?.full_name }}</p><p class="text-xs text-muted-foreground">{{ selectedPatient?.reference }}</p></div>
                    <Button variant="ghost" size="sm" @click="backToSearch">Changer</Button>
                </div>

                <p v-if="loadingContext" class="text-sm text-muted-foreground">Vérification des visites en cours...</p>
                <p v-else-if="activeVisit" class="text-sm text-emerald-600">Visite en cours (#{{ activeVisit.id }}) : l’acte y sera rattaché directement.</p>
                <p v-else class="text-sm text-amber-600">Aucune visite active : une nouvelle visite sera ouverte automatiquement.</p>

                <Field>
                    <FieldLabel>Prestation</FieldLabel>
                    <Select v-model="prestationUnitId">
                        <SelectTrigger><SelectValue placeholder="Choisir une prestation" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="unit in availablePrestationUnits" :key="unit.id" :value="String(unit.id)">{{ unit.prestation?.name }}</SelectItem>
                        </SelectContent>
                    </Select>
                </Field>
            </div>

            <DialogFooter>
                <Button variant="outline" @click="open = false">Annuler</Button>
                <Button :disabled="submitting || !selectedPatientId || !prestationUnitId" @click="submit">Enregistrer</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
