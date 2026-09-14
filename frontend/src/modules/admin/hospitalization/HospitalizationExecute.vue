<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, Field, FieldLabel, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Textarea } from '@/components'
import { AdminWrapper } from '../components'
import { ClinicalQueueService, HospitalizationService } from '@/services'
import { ArrowLeft, BedDouble, Check, Save } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const route = useRoute()
const router = useRouter()
const orderItemId = computed(() => Number(route.params.orderItemId))
const loading = ref(true)
const saving = ref(false)
const entry = ref<any>(null)
const availableBeds = ref<Array<{ id: number; code: string; room?: { code: string; name?: string | null } | null }>>([])
const selectedBedId = ref('')
const bedsLoading = ref(false)
const bedsError = ref(false)
const notes = ref('')
const patient = computed(() => entry.value?.order?.visit?.patient)
const hospitalization = computed(() => entry.value?.hospitalization)

async function loadHospitalization() {
    loading.value = true
    try {
        const item = await ClinicalQueueService.getItem('hospitalization', orderItemId.value)
        entry.value = item
        notes.value = item.hospitalization?.notes ?? ''
        await loadAvailableBeds()
    } catch {
        toast.error('Impossible de charger ce séjour.')
        router.push({ name: 'admin.clinical.hospitalizations.queue' })
    } finally { loading.value = false }
}

async function loadAvailableBeds() {
    const unitId = entry.value?.order?.unit?.id
    if (!unitId) return
    bedsLoading.value = true
    bedsError.value = false
    try {
        availableBeds.value = await HospitalizationService.availableBeds(unitId)
    } catch {
        bedsError.value = true
        toast.error('Impossible de charger les lits disponibles.')
    } finally {
        bedsLoading.value = false
    }
}

async function save() {
    saving.value = true
    try {
        await HospitalizationService.update(orderItemId.value, { hospital_bed_id: selectedBedId.value ? Number(selectedBedId.value) : null, notes: notes.value || null })
        toast.success('Séjour mis à jour.')
        await loadHospitalization()
    } catch { toast.error('Impossible d’enregistrer le séjour.') }
    finally { saving.value = false }
}

async function discharge() {
    if (!confirm('Confirmer la sortie du patient ?')) return
    saving.value = true
    try {
        if (selectedBedId.value) {
            await HospitalizationService.update(orderItemId.value, { hospital_bed_id: Number(selectedBedId.value), notes: notes.value || null })
        }
        await HospitalizationService.discharge(orderItemId.value)
        toast.success('Sortie enregistrée.')
        router.push({ name: 'admin.clinical.hospitalizations.queue' })
    } catch { toast.error('Impossible d’enregistrer la sortie.') }
    finally { saving.value = false }
}

onMounted(loadHospitalization)
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Hospitalisation'" :back="{ name: 'admin.clinical.hospitalizations.queue' }">
        <template #actions><Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.clinical.hospitalizations.queue' })"><ArrowLeft class="w-4 h-4" /> Retour aux séjours</Button></template>
        <div v-if="loading" class="rounded-2xl border bg-card p-8 text-sm text-muted-foreground">Chargement...</div>
        <div v-else class="space-y-5"><div class="relative overflow-hidden rounded-2xl border bg-card"><div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" /><div class="px-6 pb-6 -mt-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4"><div class="flex items-end gap-4"><div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center"><BedDouble class="w-7 h-7 text-primary" /></div><div><h2 class="text-lg font-bold">{{ patient?.full_name ?? 'Patient' }}</h2><div class="flex gap-2 mt-1"><code class="text-xs bg-background px-2 py-0.5 rounded">Admission #{{ entry?.order?.visit?.id }}</code><Badge variant="outline">Hospitalisation</Badge></div></div></div><Badge :variant="hospitalization?.status === 'discharged' ? 'secondary' : 'default'">{{ hospitalization?.status === 'discharged' ? 'Sorti' : 'Admis' }}</Badge></div></div>
        <div class="grid grid-cols-1 xl:grid-cols-[minmax(260px,1fr)_minmax(0,2fr)] gap-5"><aside class="rounded-2xl border bg-card p-5 self-start space-y-3"><h2 class="text-sm font-semibold">Contexte du séjour</h2><div class="border-t pt-3 text-sm space-y-2"><p><span class="text-muted-foreground">Unité: </span>{{ entry?.order?.unit?.name ?? '—' }}</p><p><span class="text-muted-foreground">Lit actuel: </span>{{ hospitalization?.hospital_bed?.room ? `${hospitalization.hospital_bed.room} · Lit ${hospitalization.hospital_bed.code}` : 'Non affecté' }}</p><p><span class="text-muted-foreground">Responsable: </span>{{ hospitalization?.responsible_doctor?.full_name ?? 'Vous' }}</p><p><span class="text-muted-foreground">État: </span>{{ hospitalization?.status ?? 'admitted' }}</p></div></aside><main class="rounded-2xl border bg-card p-6 space-y-5"><div><h2 class="text-base font-semibold">Affectation du séjour</h2><p class="text-sm text-muted-foreground">Sélectionnez un lit disponible dans l’unité du séjour.</p></div><Field><FieldLabel>Lit disponible</FieldLabel><Select v-model="selectedBedId" :disabled="hospitalization?.status === 'discharged' || bedsLoading || bedsError"><SelectTrigger><SelectValue :placeholder="bedsLoading ? 'Chargement des lits…' : bedsError ? 'Lits indisponibles' : availableBeds.length ? 'Choisir un lit' : 'Aucun lit disponible'" /></SelectTrigger><SelectContent><SelectItem v-for="bed in availableBeds" :key="bed.id" :value="String(bed.id)">{{ bed.room?.code ?? 'Chambre' }} · Lit {{ bed.code }}</SelectItem></SelectContent></Select><p v-if="bedsError" class="mt-2 text-xs text-destructive">Impossible de charger les lits disponibles.</p><p v-else-if="!bedsLoading && !availableBeds.length" class="mt-2 text-xs text-muted-foreground">Aucun lit disponible dans cette unité.</p></Field><Field><FieldLabel>Notes de séjour</FieldLabel><Textarea v-model="notes" rows="10" :disabled="hospitalization?.status === 'discharged'" /></Field><div v-if="hospitalization?.status !== 'discharged'" class="border-t pt-5 flex justify-end gap-2"><Button variant="outline" :disabled="saving" @click="save"><Save class="mr-2 w-4 h-4" /> Enregistrer</Button><Button :disabled="saving" @click="discharge"><Check class="mr-2 w-4 h-4" /> Enregistrer la sortie</Button></div></main></div></div>
    </AdminWrapper>
</template>
