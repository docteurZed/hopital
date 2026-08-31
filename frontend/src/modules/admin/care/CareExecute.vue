<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Switch, Textarea } from '@/components'
import { AdminWrapper } from '../components'
import { CareService, ClinicalQueueService } from '@/services'
import { ArrowLeft, AlertTriangle, Ban, Check } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const route = useRoute()
const router = useRouter()
const orderItemId = computed(() => Number(route.params.orderItemId))
const loading = ref(true)
const saving = ref(false)
const entry = ref<any>(null)
const details = ref('')
const dose = ref('')
const hasIncident = ref(false)
const incidentNotes = ref('')
const cancelDialogOpen = ref(false)
const cancelReason = ref('')
const patient = computed(() => entry.value?.order?.visit?.patient)
const care = computed(() => entry.value?.care_execution)
const isTerminal = computed(() => care.value?.status === 'completed' || care.value?.status === 'cancelled')

const STATUS_LABELS: Record<string, string> = { planned: 'Planifié', started: 'En cours', completed: 'Terminé', cancelled: 'Annulé' }
const STATUS_VARIANTS: Record<string, 'default' | 'outline' | 'destructive'> = { planned: 'outline', started: 'outline', completed: 'default', cancelled: 'destructive' }

async function loadCare() {
    loading.value = true
    try {
        let item = await ClinicalQueueService.getItem('care', orderItemId.value)
        if (item.workflow_status === 'ready') {
            await CareService.start(orderItemId.value)
            item = await ClinicalQueueService.getItem('care', orderItemId.value)
        }
        entry.value = item
        details.value = item.care_execution?.details ?? ''
        dose.value = item.care_execution?.dose ?? ''
        hasIncident.value = item.care_execution?.has_incident ?? false
        incidentNotes.value = item.care_execution?.incident_notes ?? ''
    } catch {
        toast.error('Impossible de charger cet acte de soin.')
        router.push({ name: 'admin.clinical.care.queue' })
    } finally {
        loading.value = false
    }
}

async function complete() {
    if (hasIncident.value && !incidentNotes.value.trim()) { toast.error('Décrivez l’incident survenu.'); return }
    saving.value = true
    try {
        await CareService.complete(orderItemId.value, { dose: dose.value || null, details: details.value || null, has_incident: hasIncident.value, incident_notes: hasIncident.value ? incidentNotes.value : null })
        toast.success('Soin terminé.')
        router.push({ name: 'admin.clinical.care.queue' })
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de terminer le soin.')
    } finally {
        saving.value = false
    }
}

async function confirmCancel() {
    if (!cancelReason.value.trim()) { toast.error('Le motif d’annulation est obligatoire.'); return }
    saving.value = true
    try {
        await CareService.cancel(orderItemId.value, cancelReason.value.trim())
        toast.success('Soin annulé.')
        cancelDialogOpen.value = false
        router.push({ name: 'admin.clinical.care.queue' })
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible d’annuler ce soin.')
    } finally {
        saving.value = false
    }
}

onMounted(loadCare)
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Exécution de soin'" :back="{ name: 'admin.clinical.care.queue' }">
        <template #actions><Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.clinical.care.queue' })"><ArrowLeft class="w-4 h-4" /> Retour à la file</Button></template>
        <div v-if="loading" class="rounded-2xl border bg-card p-8 text-sm text-muted-foreground">Chargement...</div>
        <div v-else class="space-y-5">
            <div class="relative overflow-hidden rounded-2xl border bg-card">
                <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" />
                <div class="px-6 pb-6 -mt-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div class="flex items-end gap-4">
                        <div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center"><span class="text-lg font-bold text-primary">{{ patient?.full_name?.slice(0, 2).toUpperCase() ?? '—' }}</span></div>
                        <div>
                            <h2 class="text-lg font-bold">{{ patient?.full_name ?? 'Patient' }}</h2>
                            <div class="flex gap-2 mt-1"><code class="text-xs bg-background px-2 py-0.5 rounded">Admission #{{ entry?.order?.visit?.id }}</code><Badge variant="outline">{{ entry?.prestation_unit?.prestation?.name }}</Badge></div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge v-if="care?.status" :variant="STATUS_VARIANTS[care.status]">{{ STATUS_LABELS[care.status] }}</Badge>
                        <p class="text-sm text-muted-foreground">Responsable : {{ care?.provider?.full_name ?? 'Vous' }}</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-[minmax(260px,1fr)_minmax(0,2fr)] gap-5">
                <aside class="rounded-2xl border bg-card p-5 space-y-3 self-start">
                    <h2 class="text-sm font-semibold">Contexte</h2>
                    <div class="border-t pt-3 text-sm space-y-2">
                        <p><span class="text-muted-foreground">Unité: </span>{{ entry?.order?.unit?.name ?? '—' }}</p>
                        <p><span class="text-muted-foreground">Début: </span>{{ care?.started_at ? new Date(care.started_at).toLocaleString() : '—' }}</p>
                        <p><span class="text-muted-foreground">Fin: </span>{{ care?.completed_at ? new Date(care.completed_at).toLocaleString() : '—' }}</p>
                        <p v-if="care?.status === 'cancelled'"><span class="text-muted-foreground">Motif d’annulation: </span>{{ care?.cancellation_reason ?? '—' }}</p>
                    </div>
                </aside>
                <main class="rounded-2xl border bg-card p-6 space-y-5">
                    <div><h2 class="text-base font-semibold">Exécution du soin</h2><p class="text-sm text-muted-foreground">Documentez l’acte réalisé, la dose administrée et tout incident éventuel.</p></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <Field><FieldLabel>Dose / quantité administrée</FieldLabel><Input v-model="dose" :disabled="isTerminal" placeholder="Ex: 1 ampoule, 500 mg..." /></Field>
                    </div>

                    <Field><FieldLabel>Soins réalisés / observations</FieldLabel><Textarea v-model="details" :disabled="isTerminal" rows="8" placeholder="Acte effectué, produit utilisé, observations..." /></Field>

                    <div class="rounded-lg border p-4 space-y-3" :class="hasIncident ? 'border-destructive/50 bg-destructive/5' : ''">
                        <label class="flex items-center gap-3 text-sm font-medium"><Switch v-model="hasIncident" :disabled="isTerminal" /> <AlertTriangle v-if="hasIncident" class="w-4 h-4 text-destructive" /> Un incident est survenu pendant ce soin</label>
                        <Field v-if="hasIncident"><FieldLabel>Description de l’incident</FieldLabel><Textarea v-model="incidentNotes" :disabled="isTerminal" rows="4" placeholder="Nature de l’incident, réaction du patient, mesures prises..." /></Field>
                    </div>

                    <div v-if="!isTerminal" class="border-t pt-5 flex justify-between gap-2">
                        <Button variant="destructive" :disabled="saving" @click="cancelDialogOpen = true"><Ban class="mr-2 w-4 h-4" /> Annuler le soin</Button>
                        <Button :disabled="saving" @click="complete"><Check class="mr-2 w-4 h-4" /> Terminer le soin</Button>
                    </div>
                </main>
            </div>
        </div>

        <Dialog v-model:open="cancelDialogOpen">
            <DialogContent>
                <DialogHeader><DialogTitle>Annuler ce soin</DialogTitle><DialogDescription>Indiquez le motif d’annulation (refus du patient, contre-indication, erreur de prescription...).</DialogDescription></DialogHeader>
                <Field><FieldLabel>Motif d’annulation</FieldLabel><Textarea v-model="cancelReason" rows="4" placeholder="Motif obligatoire" /></Field>
                <DialogFooter>
                    <Button variant="outline" @click="cancelDialogOpen = false">Retour</Button>
                    <Button variant="destructive" :disabled="saving" @click="confirmCancel">Confirmer l’annulation</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>

