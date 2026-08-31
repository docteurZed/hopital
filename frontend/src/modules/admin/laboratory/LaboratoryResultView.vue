<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { AdminWrapper } from '../components'
import { ClinicalQueueService } from '@/services'
import { AlertTriangle, ArrowLeft, CheckCircle2, FlaskConical, Printer } from 'lucide-vue-next'
import { printLaboratoryResult } from '@/lib/laboratory-result-print'
import { formatDate } from '@/lib/utils'
import { toast } from 'vue-sonner'

const route = useRoute()
const router = useRouter()
const loading = ref(true)
const entry = ref<any>(null)

const result = computed(() => entry.value?.laboratory_result)
const patient = computed(() => entry.value?.order?.visit?.patient)
const rows = computed(() => result.value?.items ?? [])
const abnormalCount = computed(() => rows.value.filter((item: any) => item.is_abnormal).length)
const examinationName = computed(() => entry.value?.prestation_unit?.prestation?.name ?? 'Analyse')
const interpretedBy = computed(() => result.value?.validator?.full_name ?? result.value?.validated_by ?? '—')
const interpretedAt = computed(() => result.value?.validated_at ? formatDate(result.value.validated_at, true) : null)
const parameterByLabel = computed(() => new Map((entry.value?.prestation_unit?.prestation?.exam_parameters ?? []).map((parameter: any) => [parameter.label, parameter])))

function formatBound(value: number | string | null | undefined) {
    if (value === null || value === undefined || value === '') return '—'
    const numeric = Number(value)
    return Number.isNaN(numeric) ? String(value) : numeric.toLocaleString('fr-FR')
}

function fallbackParameter(item: any) {
    return parameterByLabel.value.get(item.analyte_name) as any
}

function referenceMin(item: any) {
    return item.reference_min ?? fallbackParameter(item)?.reference_min ?? null
}

function referenceMax(item: any) {
    return item.reference_max ?? fallbackParameter(item)?.reference_max ?? null
}

function referenceText(item: any) {
    return item.reference_text ?? fallbackParameter(item)?.reference_text ?? null
}

function referenceSummary(item: any) {
    const min = referenceMin(item)
    const max = referenceMax(item)
    const text = referenceText(item)
    if (text) return text
    if (min !== null || max !== null) return `${formatBound(min)} à ${formatBound(max)}${item.unit ? ` ${item.unit}` : ''}`
    return item.normal_range?.trim() || 'Référence non renseignée'
}

function referenceKind(item: any) {
    const min = referenceMin(item)
    const max = referenceMax(item)
    if (referenceText(item)) return 'Texte'
    if (min !== null && max !== null) return 'Intervalle'
    if (min !== null) return 'Minimum'
    if (max !== null) return 'Maximum'
    return 'Non configurée'
}

function print() {
    const printed = printLaboratoryResult({
        patientName: patient.value?.full_name ?? 'Patient',
        visitId: entry.value?.order?.visit?.id ?? '—',
        examinationName: examinationName.value,
        items: rows.value,
        conclusion: result.value?.conclusion ?? '',
    })
    if (!printed) toast.error('Impossible d’ouvrir la fenêtre d’impression.')
}

async function load() {
    loading.value = true
    try {
        entry.value = await ClinicalQueueService.getItem('laboratory', Number(route.params.orderItemId))
    } catch {
        toast.error('Résultat introuvable.')
        router.push({ name: 'admin.laboratory.results' })
    } finally {
        loading.value = false
    }
}

onMounted(load)
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Résultat laboratoire'" :back="{ name: 'admin.laboratory.results' }">
        <template #actions>
            <Button variant="outline" size="icon" title="Imprimer" @click="print"><Printer class="w-4 h-4" /></Button>
            <Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.laboratory.results' })"><ArrowLeft class="w-4 h-4" /> Retour aux résultats</Button>
        </template>

        <div v-if="loading" class="rounded-2xl border bg-card p-8 text-muted-foreground">Chargement...</div>

        <div v-else class="space-y-5">
            <div class="relative overflow-hidden rounded-2xl border bg-card">
                <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" />
                <div class="px-6 pb-6 -mt-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div class="flex items-end gap-4 min-w-0">
                        <div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center shrink-0"><FlaskConical class="w-7 h-7 text-primary" /></div>
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold truncate">{{ patient?.full_name ?? 'Patient' }}</h2>
                            <div class="flex gap-2 mt-1 flex-wrap">
                                <code class="text-xs bg-background px-2 py-0.5 rounded">Admission #{{ entry?.order?.visit?.id }}</code>
                                <Badge variant="outline">{{ examinationName }}</Badge>
                            </div>
                        </div>
                    </div>
                    <Badge :variant="result?.validated_at ? 'default' : 'outline'">{{ result?.validated_at ? 'Interprété' : 'À interpréter' }}</Badge>
                </div>
            </div>

            <section class="rounded-2xl border bg-card overflow-hidden">
                <div class="p-5 sm:p-6 border-b">
                    <h2 class="text-base font-semibold">Détail des paramètres</h2>
                    <p class="text-sm text-muted-foreground">Valeurs mesurées et références applicables au patient.</p>
                </div>
                <Table>
                    <TableHeader>
                        <TableRow class="bg-muted/20">
                            <TableHead>Paramètre</TableHead>
                            <TableHead>Valeur</TableHead>
                            <TableHead>Référence</TableHead>
                            <TableHead>Observation</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="item in rows" :key="item.id">
                            <TableCell><p class="font-medium">{{ item.analyte_name }}</p></TableCell>
                            <TableCell>
                                <span class="inline-flex items-center gap-1 font-semibold" :class="item.is_abnormal ? 'text-destructive' : ''">
                                    <AlertTriangle v-if="item.is_abnormal" class="w-3.5 h-3.5" />
                                    {{ item.value ?? '—' }} {{ item.unit ?? '' }}
                                </span>
                            </TableCell>
                            <TableCell>
                                <div class="rounded-lg border bg-muted/30 px-3 py-2 text-sm">
                                    <p class="font-medium text-foreground">{{ referenceSummary(item) }}</p>
                                    <div class="mt-1 grid grid-cols-2 gap-2 text-xs text-muted-foreground">
                                        <span>Min : {{ formatBound(referenceMin(item)) }}</span>
                                        <span>Max : {{ formatBound(referenceMax(item)) }}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-muted-foreground">{{ referenceKind(item) }}</p>
                                </div>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ item.comment || '—' }}</TableCell>
                        </TableRow>
                        <TableRow v-if="!rows.length"><TableCell colspan="4" class="py-8 text-center text-muted-foreground">Aucun paramètre renseigné.</TableCell></TableRow>
                    </TableBody>
                </Table>
            </section>

            <section class="rounded-2xl border bg-card p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b pb-4 mb-4">
                    <div>
                        <h2 class="text-base font-semibold">Interprétation</h2>
                        <p class="text-sm text-muted-foreground">Conclusion biologique enregistrée pour ce résultat.</p>
                    </div>
                    <Badge :variant="result?.validated_at ? 'default' : 'outline'">{{ result?.validated_at ? `${interpretedAt} · ${interpretedBy}` : 'Non interprété' }}</Badge>
                </div>
                <p class="whitespace-pre-wrap text-sm leading-6">{{ result?.conclusion || 'Aucune interprétation renseignée.' }}</p>
            </section>
        </div>
    </AdminWrapper>
</template>
