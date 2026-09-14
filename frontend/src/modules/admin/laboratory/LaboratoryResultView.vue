<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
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
const hasAnyReference = computed(() => rows.value.some((item: any) => hasReference(item)))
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

function referenceValue(value: unknown): string | number | null {
    if (value === null || value === undefined) return null
    if (typeof value === 'string') {
        const normalized = value.trim()
        if (!normalized || ['—', '-', '–', 'N/A'].includes(normalized)) return null
        return normalized
    }
    return typeof value === 'number' ? value : null
}

function referenceMin(item: any) {
    return referenceValue(item.reference_min) ?? referenceValue(fallbackParameter(item)?.reference_min)
}

function referenceMax(item: any) {
    return referenceValue(item.reference_max) ?? referenceValue(fallbackParameter(item)?.reference_max)
}

function referenceText(item: any) {
    return referenceValue(item.reference_text) ?? referenceValue(fallbackParameter(item)?.reference_text)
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

function hasReference(item: any) {
    return Boolean(referenceText(item) || referenceMin(item) !== null || referenceMax(item) !== null || referenceValue(item.normal_range))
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
watch(() => route.params.orderItemId, load)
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
                            <p v-if="result?.validated_at" class="mt-2 text-xs text-muted-foreground">
                                Interprété par {{ interpretedBy }} le {{ interpretedAt }}
                            </p>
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
                            <TableHead><h3 class="text-lg font-bold">Paramètre</h3></TableHead>
                            <TableHead><h3 class="text-lg font-bold">Valeur</h3></TableHead>
                            <TableHead v-if="hasAnyReference">Référence</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="item in rows" :key="item.id">
                            <TableCell class="py-4"><p class="font-medium">{{ item.analyte_name }}</p></TableCell>
                            <TableCell class="py-4">
                                <span class="inline-flex items-center gap-1 font-semibold" :class="item.is_abnormal ? 'text-destructive' : ''">
                                    <AlertTriangle v-if="item.is_abnormal" class="w-3.5 h-3.5" />
                                    {{ item.value ?? '—' }} {{ item.unit ?? '' }}
                                </span>
                            </TableCell>
                            <TableCell v-if="hasAnyReference" class="py-4">
                                <div class="rounded-lg border bg-muted/30 px-3 py-2 text-sm">
                                    <template v-if="hasReference(item)">
                                        <p class="font-medium text-foreground">{{ referenceSummary(item) }}</p>
                                        <div class="mt-1 grid grid-cols-2 gap-2 text-xs text-muted-foreground">
                                            <span>Min : {{ formatBound(referenceMin(item)) }}</span>
                                            <span>Max : {{ formatBound(referenceMax(item)) }}</span>
                                        </div>
                                        <p class="mt-1 text-xs text-muted-foreground">{{ referenceKind(item) }}</p>
                                    </template>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!rows.length"><TableCell colspan="3" class="py-8 text-center text-muted-foreground">Aucun paramètre renseigné.</TableCell></TableRow>
                    </TableBody>
                </Table>
                <div v-if="result?.conclusion" class="border-t p-5 sm:p-6">
                    <div>
                        <h2 class="text-base font-semibold">Conclusion</h2>
                    </div>
                    <p class="mt-3 whitespace-pre-wrap text-sm leading-6">{{ result.conclusion }}</p>
                </div>
            </section>
        </div>
    </AdminWrapper>
</template>
