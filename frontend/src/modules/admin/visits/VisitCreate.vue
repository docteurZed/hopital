<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { Button, Input, Field, FieldLabel, Badge, Spinner } from '@/components'
import { AdminWrapper } from '../components'
import { usePatients, useVisits } from '@/composables'
import type { PatientDto } from '@/types'
import { VISIT_STATUS_LABELS } from '@/types'
import {
    Search,
    UserPlus,
    ArrowRight,
    RotateCcw,
    Stethoscope,
    XCircle,
    CalendarClock,
    X,
} from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import { PatientFormWizard } from '../patients/components'
import { formatDate } from '@/lib/utils'

const router = useRouter()

const { searchPatients, searching, searchResults, createPatient, validationErrors } = usePatients()
const { fetchPatientContext, patientContext, loadingContext, createVisit, closeVisit } = useVisits()

type Step = 'search' | 'decision' | 'opening'
const step = ref<Step>('search')

const query = ref('')
const showPatientForm = ref(false)
const submittingPatient = ref(false)
const openingVisit = ref(false)
const closingVisit = ref(false)

// Le bouton "Nouveau patient" ne fait sens que quand on n'est pas en train
// de chercher un patient existant.
const canCreatePatient = computed(() => !query.value.trim() && !showPatientForm.value)

// ---- Étape 1 : recherche ----
let searchTimeout: ReturnType<typeof setTimeout> | null = null
watch(query, (value) => {
    if (searchTimeout) clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => searchPatients(value), 500)
})

function getInitials(person: { first_name?: string; last_name?: string }) {
    return `${person.first_name?.[0] ?? ''}${person.last_name?.[0] ?? ''}`.toUpperCase() || '?'
}

function openPatientForm() {
    showPatientForm.value = true
}

function cancelPatientForm() {
    showPatientForm.value = false
}

async function selectPatient(patientId: number) {
    try {
        await fetchPatientContext(patientId)
        step.value = 'decision'
    } catch {
        toast.error('Erreur lors du chargement du contexte patient.')
    }
}

function backToSearch() {
    step.value = 'search'
    patientContext.value = null
    query.value = ''
    showPatientForm.value = false
    searchResults.value = []
}

// ---- Création d'un nouveau patient ----
async function handleCreatePatient(payload: PatientDto) {
    submittingPatient.value = true
    try {
        const patient = await createPatient(payload)
        toast.success('Patient créé avec succès.')
        showPatientForm.value = false
        await selectPatient(patient.id)
    } catch {
        toast.error('Une erreur est survenue lors de la création du patient.')
    } finally {
        submittingPatient.value = false
    }
}

// ---- Étape 2 : décision (reprendre vs nouvelle visite) ----
const activeVisit = computed(() => patientContext.value?.active_visit ?? null)
const openEpisodes = computed(() => patientContext.value?.open_episodes ?? [])

function resumeVisit() {
    if (!activeVisit.value) return
    router.push({ name: 'admin.visits.view', params: { id: activeVisit.value.id } })
}

async function closeAndOpenNewVisit() {
    if (!activeVisit.value) return
    closingVisit.value = true
    try {
        await closeVisit(activeVisit.value.id)
        step.value = 'opening'
        await submitNewVisit()
    } catch {
        toast.error('Impossible de clôturer la visite active.')
    } finally {
        closingVisit.value = false
    }
}

async function openNewEpisode() {
    await submitNewVisit()
}

async function openFollowUp(episodeId: number, encounterId: number) {
    await submitNewVisit({
        episode_of_care_id: episodeId,
        encounter_type: 'follow_up',
        follow_up_of_encounter_id: encounterId,
    })
}

// ---- Ouverture de la nouvelle visite ----
async function submitNewVisit(context: {
    episode_of_care_id?: number
    encounter_type?: 'follow_up'
    follow_up_of_encounter_id?: number
} = {}) {
    if (!patientContext.value?.patient) {
        toast.error('Sélectionnez un patient.')
        return
    }

    openingVisit.value = true
    try {
        const visit = await createVisit({
            patient_id: patientContext.value.patient.id,
            ...context,
        })
        toast.success('Visite ouverte avec succès.')
        router.push({ name: 'admin.visits.view', params: { id: visit.id } })
    } catch {
        toast.error("Erreur lors de l'ouverture de la visite.")
        step.value = 'decision'
    } finally {
        openingVisit.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Admission">
        <!-- Étape 1 : recherche patient -->
        <div v-if="step === 'search'" class="space-y-4">
            <div class="rounded-2xl border bg-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <FieldLabel class="mb-0">Rechercher un patient</FieldLabel>

                    <Transition
                        enter-active-class="transition duration-150 ease-out"
                        enter-from-class="opacity-0 scale-95"
                        enter-to-class="opacity-100 scale-100"
                        leave-active-class="transition duration-100 ease-in"
                        leave-from-class="opacity-100 scale-100"
                        leave-to-class="opacity-0 scale-95"
                    >
                        <Button
                            v-if="canCreatePatient"
                            variant="outline"
                            size="sm"
                            class="gap-1.5 shrink-0"
                            @click="openPatientForm"
                        >
                            <UserPlus class="w-3.5 h-3.5" /> Nouveau patient
                        </Button>
                    </Transition>
                </div>

                <template v-if="!showPatientForm">
                    <Field>
                        <div class="relative">
                            <Search
                                class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                v-model="query"
                                placeholder="Nom, référence ou téléphone..."
                                class="pl-9"
                                autofocus
                            />
                        </div>
                    </Field>

                    <div
                        v-if="searching"
                        class="flex items-center gap-2 text-sm text-muted-foreground py-4"
                    >
                        <Spinner class="w-4 h-4" /> Recherche en cours...
                    </div>

                    <div
                        v-else-if="query.trim() && searchResults.length === 0"
                        class="flex flex-col items-center gap-3 py-6 text-center"
                    >
                        <p class="text-sm text-muted-foreground">
                            Aucun patient trouvé pour « {{ query }} ».
                        </p>
                        <Button variant="outline" size="sm" class="gap-1.5" @click="openPatientForm">
                            <UserPlus class="w-3.5 h-3.5" /> Créer ce patient
                        </Button>
                    </div>

                    <div
                        v-else-if="searchResults.length"
                        class="divide-y border rounded-xl overflow-hidden"
                    >
                        <button
                            v-for="patient in searchResults"
                            :key="patient.id"
                            type="button"
                            class="w-full text-left px-4 py-3 hover:bg-muted/50 flex items-center justify-between gap-3"
                            @click="selectPatient(patient.id)"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div
                                    class="w-9 h-9 rounded-full bg-primary/10 text-primary flex items-center justify-center text-xs font-bold uppercase shrink-0"
                                >
                                    {{ getInitials(patient) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium text-sm truncate">
                                        {{ patient.first_name }} {{ patient.last_name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground truncate">
                                        {{ patient.reference }} · {{ patient.phone }}
                                    </p>
                                </div>
                            </div>
                            <ArrowRight class="w-4 h-4 text-muted-foreground shrink-0" />
                        </button>
                    </div>
                </template>

                <template v-else>
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium">Création d'un nouveau patient</p>
                        <Button variant="ghost" size="sm" class="gap-1.5" @click="cancelPatientForm">
                            <X class="w-3.5 h-3.5" /> Annuler
                        </Button>
                    </div>
                    <PatientFormWizard
                        mode="create"
                        :submitting="submittingPatient"
                        :validation-errors="validationErrors"
                        @submit="handleCreatePatient"
                    />
                </template>
            </div>
        </div>

        <!-- Étape 2 : décision (visite active trouvée) -->
        <div v-else-if="step === 'decision'" class="space-y-4">
            <Button variant="ghost" size="sm" class="gap-1 -ml-2" @click="backToSearch">
                <RotateCcw class="w-3.5 h-3.5" /> Changer de patient
            </Button>

            <div
                v-if="loadingContext"
                class="rounded-2xl border bg-card p-8 text-center text-sm text-muted-foreground"
            >
                Chargement...
            </div>

            <template v-else-if="patientContext">
                <div class="relative overflow-hidden rounded-2xl border bg-card">
                    <div class="h-14 bg-gradient-to-r from-primary/40 via-transparent to-primary/40"></div>
                    <div class="px-6 pb-5 -mt-7 flex items-end gap-4">
                        <div class="w-14 h-14 rounded-full bg-background shadow-sm border flex items-center justify-center text-sm font-bold text-primary uppercase shrink-0">
                            {{ getInitials(patientContext.patient) }}
                        </div>
                        <div class="pb-1">
                            <p class="font-semibold">
                                {{ patientContext.patient.first_name }}
                                {{ patientContext.patient.last_name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ patientContext.patient.reference }} · {{ patientContext.patient.phone }}
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    v-if="activeVisit"
                    class="rounded-2xl border bg-gradient-to-r from-muted/40 via-muted to-muted/40 p-5"
                >
                    <div class="flex items-center gap-2 mb-4">
                        <Stethoscope class="w-4 h-4 text-amber-600" />
                        <p class="text-sm font-semibold text-amber-600">
                            Ce patient a déjà une admission en cours
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                        <div>
                            <p class="font-semibold">{{ activeVisit.reference }}</p>
                            <p v-if="activeVisit.created_at" class="text-xs text-muted-foreground flex items-center gap-1 mt-0.5">
                                <CalendarClock class="w-3.5 h-3.5" />
                                Ouverte le {{ formatDate(activeVisit.created_at) }}
                            </p>
                        </div>
                        <Badge variant="outline">{{ VISIT_STATUS_LABELS[activeVisit.status] }}</Badge>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2">
                        <Button class="gap-2 flex-1" @click="resumeVisit">
                            <ArrowRight class="w-4 h-4" /> Reprendre cette visite
                        </Button>
                        <Button
                            variant="outline"
                            class="gap-2 flex-1"
                            :disabled="closingVisit"
                            @click="closeAndOpenNewVisit"
                        >
                            <XCircle class="w-4 h-4" />
                            {{ closingVisit ? 'Clôture...' : 'Clôturer et ouvrir une nouvelle visite' }}
                        </Button>
                    </div>
                </div>

                <div v-else class="rounded-2xl border bg-card p-5 space-y-4">
                    <div>
                        <p class="text-sm font-semibold">Nouvelle prise en charge</p>
                        <p class="text-sm text-muted-foreground mt-1">
                            Ouvrez un nouvel épisode ou créez un contrôle dans un épisode encore actif.
                        </p>
                    </div>

                    <Button class="gap-2 w-full" @click="openNewEpisode">
                        <Stethoscope class="w-4 h-4" /> Nouvelle prise en charge
                    </Button>

                    <div v-if="openEpisodes.length" class="border-t pt-4 space-y-3">
                        <p class="text-sm font-medium">Contrôle d'un épisode ouvert</p>
                        <div v-for="episode in openEpisodes" :key="episode.id" class="border rounded-xl p-3 space-y-2">
                            <p class="text-sm font-medium">{{ episode.reason || 'Épisode de soins en cours' }}</p>
                            <Button
                                v-for="encounter in episode.encounters"
                                :key="encounter.id"
                                variant="outline"
                                size="sm"
                                class="w-full justify-start gap-2"
                                @click="openFollowUp(episode.id, encounter.id)"
                            >
                                <CalendarClock class="w-3.5 h-3.5" />
                                Contrôle de l'interaction du {{ formatDate(encounter.created_at) }}
                            </Button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div
            v-else-if="step === 'opening'"
            class="rounded-2xl border bg-card p-10 flex flex-col items-center justify-center gap-3 text-center"
        >
            <Spinner class="w-5 h-5" />
            <p class="text-sm text-muted-foreground">
                Ouverture de la visite<span v-if="patientContext?.patient">
                    pour {{ patientContext.patient.first_name }} {{ patientContext.patient.last_name }}</span
                >...
            </p>
        </div>
    </AdminWrapper>
</template>