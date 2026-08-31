<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Textarea } from '@/components'
import { AdminWrapper } from '../components'
import { ClinicalQueueService, LaboratoryService } from '@/services'
import { ArrowLeft, FlaskConical, Save } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const route = useRoute()
const router = useRouter()
const orderItemId = computed(() => Number(route.params.orderItemId))
const loading = ref(true)
const saving = ref(false)
const entry = ref<any>(null)
const specimen = ref({ type: 'Sang', container: '', notes: '' })
const patient = computed(() => entry.value?.order?.visit?.patient)

async function loadItem() {
    loading.value = true
    try { entry.value = await ClinicalQueueService.getItem('laboratory', orderItemId.value) }
    catch { toast.error('Impossible de charger la demande de prélèvement.'); router.push({ name: 'admin.clinical.laboratory.queue' }) }
    finally { loading.value = false }
}

async function collect() {
    if (!entry.value?.order?.visit?.id) return
    saving.value = true
    try {
        await LaboratoryService.createSpecimen({ visit_id: entry.value.order.visit.id, order_item_ids: [orderItemId.value], type: specimen.value.type, container: specimen.value.container || null, notes: specimen.value.notes || null })
        toast.success('Prélèvement enregistré. La demande est disponible pour analyse.')
        router.push({ name: 'admin.clinical.laboratory.analysis-queue' })
    } catch (error: any) { toast.error(error?.message ?? 'Impossible d’enregistrer le prélèvement.') }
    finally { saving.value = false }
}

onMounted(loadItem)
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Prélèvement'" :back="{ name: 'admin.clinical.laboratory.queue' }">
        <template #actions><Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.clinical.laboratory.queue' })"><ArrowLeft class="w-4 h-4" /> Retour à la file</Button></template>
        <div v-if="loading" class="rounded-2xl border bg-card p-8 text-sm text-muted-foreground">Chargement...</div>
        <div v-else class="space-y-5"><div class="relative overflow-hidden rounded-2xl border bg-card"><div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" /><div class="px-6 pb-6 -mt-8 flex items-end justify-between gap-4"><div class="flex items-end gap-4"><div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center"><FlaskConical class="w-7 h-7 text-primary" /></div><div><h2 class="text-lg font-bold">{{ patient?.full_name ?? 'Patient' }}</h2><div class="flex gap-2 mt-1"><code class="text-xs bg-background px-2 py-0.5 rounded">Admission #{{ entry?.order?.visit?.id }}</code><Badge variant="outline">{{ entry?.prestation_unit?.prestation?.name }}</Badge></div></div></div></div></div><main class="max-w-2xl rounded-2xl border bg-card p-6 space-y-5"><div><h2 class="text-base font-semibold">Enregistrer le prélèvement</h2><p class="text-sm text-muted-foreground">Une fois enregistré, l’examen sera transmis à la file d’analyse.</p></div><div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><Field><FieldLabel>Type d’échantillon</FieldLabel><Select v-model="specimen.type"><SelectTrigger><SelectValue /></SelectTrigger><SelectContent><SelectItem value="Sang">Sang</SelectItem><SelectItem value="Urine">Urine</SelectItem><SelectItem value="Autre">Autre</SelectItem></SelectContent></Select></Field><Field><FieldLabel>Contenant</FieldLabel><Input v-model="specimen.container" placeholder="Ex: tube EDTA" /></Field></div><Field><FieldLabel>Note de prélèvement</FieldLabel><Textarea v-model="specimen.notes" rows="5" /></Field><div class="border-t pt-5 flex justify-end"><Button :disabled="saving" @click="collect"><Save class="mr-2 w-4 h-4" /> Enregistrer le prélèvement</Button></div></main></div>
    </AdminWrapper>
</template>
