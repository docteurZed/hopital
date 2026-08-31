<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, Field, FieldLabel, Input, Textarea } from '@/components'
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
const room = ref('')
const bed = ref('')
const notes = ref('')
const patient = computed(() => entry.value?.order?.visit?.patient)
const hospitalization = computed(() => entry.value?.hospitalization)

async function loadHospitalization() {
    loading.value = true
    try {
        const item = await ClinicalQueueService.getItem('hospitalization', orderItemId.value)
        entry.value = item
        room.value = item.hospitalization?.room ?? ''
        bed.value = item.hospitalization?.bed ?? ''
        notes.value = item.hospitalization?.notes ?? ''
    } catch {
        toast.error('Impossible de charger ce séjour.')
        router.push({ name: 'admin.clinical.hospitalizations.queue' })
    } finally { loading.value = false }
}

async function save() {
    saving.value = true
    try {
        await HospitalizationService.update(orderItemId.value, { room: room.value || null, bed: bed.value || null, notes: notes.value || null })
        toast.success('Séjour mis à jour.')
        await loadHospitalization()
    } catch { toast.error('Impossible d’enregistrer le séjour.') }
    finally { saving.value = false }
}

async function discharge() {
    if (!confirm('Confirmer la sortie du patient ?')) return
    saving.value = true
    try {
        await HospitalizationService.update(orderItemId.value, { room: room.value || null, bed: bed.value || null, notes: notes.value || null })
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
        <div class="grid grid-cols-1 xl:grid-cols-[minmax(260px,1fr)_minmax(0,2fr)] gap-5"><aside class="rounded-2xl border bg-card p-5 self-start space-y-3"><h2 class="text-sm font-semibold">Contexte du séjour</h2><div class="border-t pt-3 text-sm space-y-2"><p><span class="text-muted-foreground">Unité: </span>{{ entry?.order?.unit?.name ?? '—' }}</p><p><span class="text-muted-foreground">Responsable: </span>{{ hospitalization?.responsible_doctor?.full_name ?? 'Vous' }}</p><p><span class="text-muted-foreground">État: </span>{{ hospitalization?.status ?? 'admitted' }}</p></div></aside><main class="rounded-2xl border bg-card p-6 space-y-5"><div><h2 class="text-base font-semibold">Affectation du séjour</h2><p class="text-sm text-muted-foreground">Attribuez le lit et documentez les informations importantes.</p></div><div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><Field><FieldLabel>Chambre</FieldLabel><Input v-model="room" :disabled="hospitalization?.status === 'discharged'" placeholder="Ex: 203" /></Field><Field><FieldLabel>Lit</FieldLabel><Input v-model="bed" :disabled="hospitalization?.status === 'discharged'" placeholder="Ex: B" /></Field></div><Field><FieldLabel>Notes de séjour</FieldLabel><Textarea v-model="notes" rows="10" :disabled="hospitalization?.status === 'discharged'" /></Field><div v-if="hospitalization?.status !== 'discharged'" class="border-t pt-5 flex justify-end gap-2"><Button variant="outline" :disabled="saving" @click="save"><Save class="mr-2 w-4 h-4" /> Enregistrer</Button><Button :disabled="saving" @click="discharge"><Check class="mr-2 w-4 h-4" /> Enregistrer la sortie</Button></div></main></div></div>
    </AdminWrapper>
</template>
