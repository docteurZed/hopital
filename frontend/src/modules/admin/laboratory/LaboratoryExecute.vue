<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, Field, FieldLabel, Input, Textarea } from '@/components'
import { AdminWrapper } from '../components'
import { ClinicalQueueService, LaboratoryService } from '@/services'
import { ArrowDown, ArrowLeft, ArrowUp, Check, FlaskConical, Printer, Save } from 'lucide-vue-next'
import { printLaboratoryResult } from '@/lib/laboratory-result-print'
import { toast } from 'vue-sonner'

type ResultRow = { analyte_name: string; value: string; unit: string; normal_range: string; reference_min: number | null; reference_max: number | null; reference_text: string | null; is_abnormal: boolean; comment: string }
const route = useRoute()
const router = useRouter()
const itemId = computed(() => Number(route.params.orderItemId))
const loading = ref(true)
const saving = ref(false)
const entry = ref<any>(null)
const conclusion = ref('')
const rows = ref<ResultRow[]>([])
const patient = computed(() => entry.value?.order?.visit?.patient)
const result = computed(() => entry.value?.laboratory_result)

function rangeLabel(parameter: any) {
    return parameter.reference_text || (parameter.reference_min !== null || parameter.reference_max !== null ? `${parameter.reference_min ?? '—'} - ${parameter.reference_max ?? '—'}` : '—')
}
function updateAbnormal(row: ResultRow) {
    const value = Number(row.value)
    row.is_abnormal = row.value !== '' && !Number.isNaN(value) && ((row.reference_min !== null && value < row.reference_min) || (row.reference_max !== null && value > row.reference_max))
}
function abnormalDirection(row: ResultRow): 'low' | 'high' | null {
    if (!row.is_abnormal) return null
    const value = Number(row.value)
    if (row.value === '' || Number.isNaN(value)) return null
    if (row.reference_min !== null && value < row.reference_min) return 'low'
    if (row.reference_max !== null && value > row.reference_max) return 'high'
    return null
}
async function load() {
    loading.value = true
    try {
        const [item, template] = await Promise.all([ClinicalQueueService.getItem('laboratory', itemId.value), LaboratoryService.getResultTemplate(itemId.value)])
        entry.value = item
        conclusion.value = item.laboratory_result?.conclusion ?? ''
        const existing = new Map((item.laboratory_result?.items ?? []).map((value) => [value.analyte_name, value]))
        rows.value = template.map((parameter) => {
            const saved = existing.get(parameter.label)
            const row: ResultRow = { analyte_name: parameter.label, value: saved?.value ?? '', unit: parameter.unit ?? '', normal_range: rangeLabel(parameter), reference_min: parameter.reference_min, reference_max: parameter.reference_max, reference_text: parameter.reference_text ?? null, is_abnormal: saved?.is_abnormal ?? false, comment: saved?.comment ?? '' }
            updateAbnormal(row)
            return row
        })
    } catch {
        toast.error('Impossible de charger cette analyse.')
        router.push({ name: 'admin.clinical.laboratory.analysis-queue' })
    } finally { loading.value = false }
}
async function save(validate = false) {
    if (!rows.value.length) { toast.error('Aucun paramètre n’est configuré pour cette prestation.'); return }
    saving.value = true
    try {
        await LaboratoryService.saveResult(itemId.value, { conclusion: conclusion.value || null, items: rows.value })
        if (validate) { await LaboratoryService.validateResult(itemId.value); toast.success('Résultat validé.'); router.push({ name: 'admin.laboratory.results' }); return }
        toast.success('Résultat enregistré.'); await load()
    } catch (error: any) { toast.error(error?.message ?? 'Impossible d’enregistrer le résultat.') }
    finally { saving.value = false }
}
function print() {
    const printed = printLaboratoryResult({ patientName: patient.value?.full_name ?? 'Patient', visitId: entry.value?.order?.visit?.id ?? '—', examinationName: entry.value?.prestation_unit?.prestation?.name ?? 'Analyse', items: rows.value, conclusion: conclusion.value })
    if (!printed) toast.error('Impossible d’ouvrir la fenêtre d’impression.')
}
onMounted(load)
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Résultat laboratoire'" :back="{ name: 'admin.clinical.laboratory.analysis-queue' }">
        <template #actions><Button v-if="result?.validated_at" variant="outline" size="icon" title="Imprimer les résultats" @click="print"><Printer class="w-4 h-4" /></Button><Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.clinical.laboratory.analysis-queue' })"><ArrowLeft class="w-4 h-4" /> Retour aux analyses</Button></template>
        <div v-if="loading" class="rounded-2xl border bg-card p-8 text-sm text-muted-foreground">Chargement...</div>
        <div v-else class="space-y-5"><div class="relative overflow-hidden rounded-2xl border bg-card"><div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40"/><div class="px-6 pb-6 -mt-8 flex items-end justify-between gap-4"><div class="flex items-end gap-4"><div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center"><FlaskConical class="w-7 h-7 text-primary"/></div><div><h2 class="text-lg font-bold">{{ patient?.full_name ?? 'Patient' }}</h2><div class="flex gap-2 mt-1"><code class="text-xs bg-background px-2 py-0.5 rounded">Admission #{{ entry?.order?.visit?.id }}</code><Badge variant="outline">{{ entry?.prestation_unit?.prestation?.name }}</Badge></div></div></div><Badge :variant="result?.validated_at ? 'default' : 'outline'">{{ result?.validated_at ? 'Validé' : 'À valider' }}</Badge></div></div><main class="rounded-2xl border bg-card p-5 sm:p-6 space-y-5"><div><h2 class="text-base font-semibold">Résultats d’analyse</h2><p class="text-sm text-muted-foreground">Les paramètres, unités et références sont déterminés par le modèle de l’examen et le profil du patient.</p></div><div v-if="!rows.length" class="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">Aucun paramètre configuré pour cette prestation.</div><div v-for="row in rows" :key="row.analyte_name" class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_150px_160px] gap-3 items-end rounded-lg bg-muted/40 p-4"><div><p class="text-sm font-semibold flex items-center gap-2">{{ row.analyte_name }}<Badge v-if="row.is_abnormal" variant="destructive" class="gap-1"><ArrowDown v-if="abnormalDirection(row) === 'low'" class="w-3 h-3"/><ArrowUp v-else class="w-3 h-3"/>{{ abnormalDirection(row) === 'low' ? 'Bas' : 'Élevé' }}</Badge></p><p class="text-xs text-muted-foreground">Norme: {{ row.normal_range }}{{ row.unit ? ` ${row.unit}` : '' }}</p></div><Field><FieldLabel>Résultat</FieldLabel><Input v-model="row.value" :class="row.is_abnormal ? 'border-destructive text-destructive' : ''" @update:model-value="updateAbnormal(row)"/></Field><Field><FieldLabel>Commentaire</FieldLabel><Input v-model="row.comment"/></Field></div><Field><FieldLabel>Interprétation finale</FieldLabel><Textarea v-model="conclusion" rows="5" placeholder="Interprétation et conclusion biologique..."/></Field><div v-if="!result?.validated_at" class="border-t pt-5 flex justify-end gap-2"><Button variant="outline" :disabled="saving" @click="save()"><Save class="mr-2 w-4 h-4"/> Enregistrer</Button><Button :disabled="saving" @click="save(true)"><Check class="mr-2 w-4 h-4"/> Valider le résultat</Button></div></main></div>
    </AdminWrapper>
</template>
