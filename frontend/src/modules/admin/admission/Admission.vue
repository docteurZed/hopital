<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import {
    Button, Input, Field, FieldLabel, Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
    Badge, Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription, Spinner,
} from '@/components'
import { AdminWrapper } from '../components'
import { usePatientFlow, usePatients, usePrestationUnits, useUnits } from '@/composables'
import type { OrderTypeV2, PatientDto } from '@/types'
import { ORDER_V2_TYPE_LABELS, VISIT_V2_STATUS_LABELS } from '@/types'
import { Search, UserPlus, ArrowRight, RotateCcw } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import { PatientFormWizard } from '../patients/components'

const router = useRouter()

const { searchPatients, searching, searchResults, createPatient, validationErrors } = usePatients()
const { fetchPatientContext, patientContext, loadingContext, resetPatientContext, openVisit } = usePatientFlow()
const { fetchPrestationUnits, prestationUnits } = usePrestationUnits()
const { fetchActiveUnits, activeUnits } = useUnits()

type Step = 'search' | 'decision'
const step = ref<Step>('search')

const query = ref('')
const createDialogOpen = ref(false)
const submittingPatient = ref(false)
const openingVisit = ref(false)

// ---- Étape 1 : recherche ----
let searchTimeout: ReturnType<typeof setTimeout> | null = null
watch(query, (value) => {
    if (searchTimeout) clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => searchPatients(value), 300)
})

async function selectPatient(patientId: number) {
    await fetchPatientContext(patientId)
    step.value = 'decision'
}

function backToSearch() {
    step.value = 'search'
    resetPatientContext()
    query.value = ''
    searchResults.value = []
}

// ---- Création d'un nouveau patient ----
async function handleCreatePatient(payload: PatientDto) {
    submittingPatient.value = true
    try {
        const patient = await createPatient(payload)
        toast.success('Patient créé avec succès.')
        createDialogOpen.value = false
        await selectPatient(patient.id)
    } catch (e) {
        toast.error('Une erreur est survenue lors de la création du patient.')
    } finally {
        submittingPatient.value = false
    }
}

// ---- Étape 2 : décision (reprendre vs nouvelle visite) ----
const hasActiveVisit = computed(() => !!patientContext.value?.active_visit)

function resumeVisit() {
    if (!patientContext.value?.active_visit) return
    router.push({ name: 'admin.visits.view', params: { id: patientContext.value.active_visit.id } })
}

// ---- Formulaire d'ouverture de nouvelle visite ----
const selectedOrderType = ref<OrderTypeV2>('CONSULTATION')
const destinationUnitId = ref('')
const selectedPrestationUnitId = ref('')
const notes = ref('')

const orderTypeOptions = Object.entries(ORDER_V2_TYPE_LABELS).map(([value, label]) => ({ value: value as OrderTypeV2, label }))
const unitOptions = computed(() => activeUnits.value.map((u) => ({ value: String(u.id), label: u.name })))
const prestationUnitOptions = computed(() =>
    prestationUnits.value
        .filter((item) => !destinationUnitId.value || String(item.unit?.id ?? '') === destinationUnitId.value)
        .map((item) => ({ value: String(item.id), label: `${item.prestation?.name} (${item.unit?.name ?? 'Unité'})` }))
)

async function submitNewVisit() {
    if (!patientContext.value?.patient || !selectedPrestationUnitId.value) {
        toast.error('Veuillez renseigner la prestation.')
        return
    }

    openingVisit.value = true
    try {
        const visit = await openVisit({
            patient_id: patientContext.value.patient.id,
            notes: notes.value.trim() || null,
            initial_orders: [
                {
                    destination_unit_id: destinationUnitId.value ? Number(destinationUnitId.value) : null,
                    type: selectedOrderType.value,
                    items: [{ prestation_unit_id: Number(selectedPrestationUnitId.value), quantity: 1 }],
                },
            ],
        })
        toast.success('Visite ouverte avec succès.')
        router.push({ name: 'admin.visits.view', params: { id: visit.id } })
    } catch {
        toast.error("Erreur lors de l'ouverture de la visite.")
    } finally {
        openingVisit.value = false
    }
}

onMounted(async () => {
    await Promise.all([
        fetchPrestationUnits({ per_page: 100 }),
        fetchActiveUnits(),
    ])
})
</script>

<template>
    <AdminWrapper title="Accueil / Admission">
        <!-- Étape 1 : recherche patient -->
        <div v-if="step === 'search'" class="max-w-2xl space-y-4">
            <div class="rounded-2xl border bg-card p-6 space-y-4">
                <Field>
                    <FieldLabel>Rechercher un patient</FieldLabel>
                    <div class="relative">
                        <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
                        <Input v-model="query" placeholder="Nom, référence ou téléphone..." class="pl-9" />
                    </div>
                </Field>

                <div v-if="searching" class="flex items-center gap-2 text-sm text-muted-foreground py-4">
                    <Spinner class="w-4 h-4" /> Recherche en cours...
                </div>

                <div v-else-if="query.trim() && searchResults.length === 0" class="text-sm text-muted-foreground py-4 text-center">
                    Aucun patient trouvé pour « {{ query }} ».
                </div>

                <div v-else-if="searchResults.length" class="divide-y border rounded-xl overflow-hidden">
                    <button v-for="patient in searchResults" :key="patient.id" type="button"
                        class="w-full text-left px-4 py-3 hover:bg-muted/50 flex items-center justify-between"
                        @click="selectPatient(patient.id)">
                        <div>
                            <p class="font-medium text-sm">{{ patient.first_name }} {{ patient.last_name }}</p>
                            <p class="text-xs text-muted-foreground">{{ patient.reference }} · {{ patient.phone }}</p>
                        </div>
                        <ArrowRight class="w-4 h-4 text-muted-foreground" />
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-center">
                <Button variant="outline" class="gap-2" @click="createDialogOpen = true">
                    <UserPlus class="w-4 h-4" /> Ce patient n'existe pas encore
                </Button>
            </div>
        </div>

        <!-- Étape 2 : décision / formulaire -->
        <div v-else-if="step === 'decision'" class="max-w-3xl space-y-4">
            <Button variant="ghost" size="sm" class="gap-1 -ml-2" @click="backToSearch">
                <RotateCcw class="w-3.5 h-3.5" /> Changer de patient
            </Button>

            <div v-if="loadingContext" class="rounded-2xl border bg-card p-8 text-center text-sm text-muted-foreground">
                Chargement...
            </div>

            <template v-else-if="patientContext">
                <div class="rounded-2xl border bg-card p-4 flex items-center justify-between">
                    <div>
                        <p class="font-semibold">{{ patientContext.patient.first_name }} {{ patientContext.patient.last_name }}</p>
                        <p class="text-xs text-muted-foreground">{{ patientContext.patient.reference }} · {{ patientContext.patient.phone }}</p>
                    </div>
                    <Badge v-if="hasActiveVisit" variant="outline">{{ VISIT_V2_STATUS_LABELS[patientContext.active_visit.status] }}</Badge>
                </div>

                <!-- Cas 1 : une visite est déjà en cours -->
                <div v-if="hasActiveVisit" class="rounded-2xl border bg-amber-50 dark:bg-amber-950/30 p-6 space-y-3">
                    <p class="text-sm">
                        Ce patient a déjà une visite en cours (réf. <strong>{{ patientContext.active_visit.reference }}</strong>).
                        Vous ne pouvez pas en ouvrir une nouvelle tant que celle-ci n'est pas clôturée.
                    </p>
                    <Button class="gap-1" @click="resumeVisit">
                        Reprendre cette visite <ArrowRight class="w-4 h-4" />
                    </Button>
                </div>

                <!-- Cas 2 : pas de visite active -> ouverture d'une nouvelle -->
                <div v-else class="rounded-2xl border bg-card p-6 space-y-4">
                    <h3 class="font-semibold text-sm">Nouvelle visite</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <Field>
                            <FieldLabel>Type d'ordre initial</FieldLabel>
                            <Select v-model="selectedOrderType">
                                <SelectTrigger><SelectValue placeholder="Type" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="option in orderTypeOptions" :key="option.value" :value="option.value">{{ option.label }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>

                        <Field>
                            <FieldLabel>Unité destination</FieldLabel>
                            <Select v-model="destinationUnitId">
                                <SelectTrigger><SelectValue placeholder="Sélectionner une unité" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="unit in unitOptions" :key="unit.value" :value="unit.value">{{ unit.label }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>
                    </div>

                    <Field>
                        <FieldLabel>Prestation</FieldLabel>
                        <Select v-model="selectedPrestationUnitId">
                            <SelectTrigger><SelectValue placeholder="Sélectionner une prestation" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="option in prestationUnitOptions" :key="option.value" :value="option.value">{{ option.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>

                    <Field>
                        <FieldLabel>Notes</FieldLabel>
                        <Input v-model="notes" placeholder="Contexte d'admission" />
                    </Field>

                    <div class="flex justify-end">
                        <Button :disabled="openingVisit" @click="submitNewVisit">
                            {{ openingVisit ? 'Ouverture...' : 'Ouvrir la visite' }}
                        </Button>
                    </div>
                </div>
            </template>
        </div>

        <!-- Dialog : création d'un nouveau patient -->
        <Dialog v-model:open="createDialogOpen">
            <DialogContent class="sm:max-w-3xl w-full max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Nouveau patient</DialogTitle>
                    <DialogDescription>Créez le dossier du patient pour l'admettre immédiatement après.</DialogDescription>
                </DialogHeader>
                <PatientFormWizard mode="create" :submitting="submittingPatient" :validation-errors="validationErrors"
                    @submit="handleCreatePatient" />
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>