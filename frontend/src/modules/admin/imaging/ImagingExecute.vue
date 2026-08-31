<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, Field, FieldLabel, Textarea } from '@/components'
import { AdminWrapper } from '../components'
import { ClinicalQueueService, ImagingService } from '@/services'
import { ArrowLeft, Check, Save } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const route = useRoute()
const router = useRouter()
const orderItemId = computed(() => Number(route.params.orderItemId))
const loading = ref(true)
const saving = ref(false)
const entry = ref<any>(null)
const report = ref('')
const patient = computed(() => entry.value?.order?.visit?.patient)
const imaging = computed(() => entry.value?.imaging_report)

async function loadReport() {
    loading.value = true
    try {
        let item = await ClinicalQueueService.getItem('imaging', orderItemId.value)
        if (item.workflow_status === 'ready') {
            await ImagingService.start(orderItemId.value)
            item = await ClinicalQueueService.getItem('imaging', orderItemId.value)
        }
        entry.value = item
        report.value = item.imaging_report?.report ?? ''
    } catch {
        toast.error('Impossible de charger le compte-rendu.')
        router.push({ name: 'admin.clinical.imaging.queue' })
    } finally { loading.value = false }
}

async function save(validate = false) {
    saving.value = true
    try {
        await ImagingService.saveReport(orderItemId.value, { report: report.value || null })
        if (validate) {
            await ImagingService.validateReport(orderItemId.value)
            toast.success('Compte-rendu validé.')
            router.push({ name: 'admin.clinical.imaging.queue' })
        } else {
            toast.success('Compte-rendu enregistré.')
            await loadReport()
        }
    } catch { toast.error('Impossible d’enregistrer le compte-rendu.') }
    finally { saving.value = false }
}

onMounted(loadReport)
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Compte-rendu imagerie'" :back="{ name: 'admin.clinical.imaging.queue' }">
        <template #actions><Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.clinical.imaging.queue' })"><ArrowLeft class="w-4 h-4" /> Retour à la file</Button></template>
        <div v-if="loading" class="rounded-2xl border bg-card p-8 text-sm text-muted-foreground">Chargement...</div>
        <div v-else class="space-y-5"><div class="relative overflow-hidden rounded-2xl border bg-card"><div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" /><div class="px-6 pb-6 -mt-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4"><div class="flex items-end gap-4"><div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center"><span class="text-lg font-bold text-primary">{{ patient?.full_name?.slice(0, 2).toUpperCase() ?? '—' }}</span></div><div><h2 class="text-lg font-bold">{{ patient?.full_name ?? 'Patient' }}</h2><div class="flex gap-2 mt-1"><code class="text-xs bg-background px-2 py-0.5 rounded">Admission #{{ entry?.order?.visit?.id }}</code><Badge variant="outline">{{ entry?.prestation_unit?.prestation?.name }}</Badge></div></div></div><p class="text-sm text-muted-foreground">{{ imaging?.validated_at ? 'Validé' : 'Examen réalisé · compte-rendu à saisir' }}</p></div></div>
        <div class="grid grid-cols-1 xl:grid-cols-[minmax(260px,1fr)_minmax(0,2fr)] gap-5"><aside class="rounded-2xl border bg-card p-5 self-start"><h2 class="text-sm font-semibold">Contexte</h2><div class="border-t mt-3 pt-3 text-sm space-y-2"><p><span class="text-muted-foreground">Unité: </span>{{ entry?.order?.unit?.name ?? '—' }}</p><p><span class="text-muted-foreground">Statut: </span>{{ imaging?.validated_at ? 'Validé' : 'Examen réalisé, compte-rendu à valider' }}</p></div></aside><main class="rounded-2xl border bg-card p-6 space-y-5"><div><h2 class="text-base font-semibold">Compte-rendu</h2><p class="text-sm text-muted-foreground">Saisissez les constatations et la conclusion radiologique.</p></div><Field><FieldLabel>Rapport</FieldLabel><Textarea v-model="report" rows="16" :disabled="Boolean(imaging?.validated_at)" placeholder="Constatations, interprétation et conclusion..." /></Field><div v-if="!imaging?.validated_at" class="border-t pt-5 flex justify-end gap-2"><Button variant="outline" :disabled="saving" @click="save()"><Save class="mr-2 w-4 h-4" /> Enregistrer</Button><Button :disabled="saving || !report.trim()" @click="save(true)"><Check class="mr-2 w-4 h-4" /> Valider le compte-rendu</Button></div></main></div></div>
    </AdminWrapper>
</template>
