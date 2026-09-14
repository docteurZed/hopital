<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { AdminWrapper } from '../components'
import { ClinicalQueueService } from '@/services'
import { ArrowLeft, ScanLine } from 'lucide-vue-next'
import { formatDate } from '@/lib/utils'
import { toast } from 'vue-sonner'

const route = useRoute()
const router = useRouter()
const orderItemId = computed(() => Number(route.params.orderItemId))
const loading = ref(true)
const entry = ref<any>(null)

const patient = computed(() => entry.value?.order?.visit?.patient)
const report = computed(() => entry.value?.imaging_report)
const examName = computed(() => entry.value?.prestation_unit?.prestation?.name ?? 'Examen d’imagerie')
const items = computed(() => report.value?.items ?? [])
const validatorName = computed(() => report.value?.validator?.full_name ?? report.value?.validated_by ?? '—')
const validatedAt = computed(() => report.value?.validated_at ? formatDate(report.value.validated_at, true) : null)

async function loadReport() {
    loading.value = true
    try {
        entry.value = await ClinicalQueueService.getItem('imaging', orderItemId.value)
    } catch {
        toast.error('Compte-rendu introuvable.')
        router.push({ name: 'admin.imaging.reports' })
    } finally {
        loading.value = false
    }
}

onMounted(loadReport)
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Compte-rendu imagerie'" :back="{ name: 'admin.imaging.reports' }">
        <template #actions>
            <Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.imaging.reports' })"><ArrowLeft class="w-4 h-4" /> Retour aux comptes-rendus</Button>
        </template>

        <div v-if="loading" class="rounded-2xl border bg-card p-8 text-sm text-muted-foreground">Chargement...</div>

        <div v-else class="space-y-5">
            <div class="relative overflow-hidden rounded-2xl border bg-card">
                <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" />
                <div class="px-6 pb-6 -mt-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div class="flex items-end gap-4 min-w-0">
                        <div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center shrink-0"><ScanLine class="w-7 h-7 text-primary" /></div>
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold truncate">{{ patient?.full_name ?? 'Patient' }}</h2>
                            <div class="flex gap-2 mt-1 flex-wrap">
                                <code class="text-xs bg-background px-2 py-0.5 rounded">Admission #{{ entry?.order?.visit?.id ?? '—' }}</code>
                                <Badge variant="outline">{{ examName }}</Badge>
                            </div>
                            <p v-if="report?.validated_at" class="mt-2 text-xs text-muted-foreground">Interprété par {{ validatorName }} le {{ validatedAt }}</p>
                        </div>
                    </div>
                    <Badge :variant="report?.validated_at ? 'default' : 'outline'">{{ report?.validated_at ? 'Validé' : 'À valider' }}</Badge>
                </div>
            </div>

            <section class="rounded-2xl border bg-card overflow-hidden">
                <div class="p-5 sm:p-6 border-b">
                    <div>
                        <h2 class="text-base font-semibold">Détail du compte-rendu</h2>
                        <p class="text-sm text-muted-foreground">Valeurs renseignées pour chaque paramètre de l’examen.</p>
                    </div>
                </div>
                <Table v-if="items.length">
                    <TableHeader><TableRow class="bg-muted/20"><TableHead><h3 class="text-lg font-bold">Paramètre</h3></TableHead><TableHead><h3 class="text-lg font-bold">Valeur</h3></TableHead></TableRow></TableHeader>
                    <TableBody><TableRow v-for="item in items" :key="item.id"><TableCell class="py-4 font-medium">{{ item.parameter_label }}</TableCell><TableCell class="py-4">{{ item.value ?? '—' }}<span v-if="item.unit" class="ml-1 text-muted-foreground">{{ item.unit }}</span></TableCell></TableRow></TableBody>
                </Table>
                <p v-if="report?.report" class="whitespace-pre-wrap text-sm leading-6 border-t px-5 py-5">{{ report.report }}</p>
                <div v-if="report?.conclusion" class="border-t px-5 py-5">
                    <h2 class="text-base font-semibold">Conclusion</h2>
                    <p class="mt-3 whitespace-pre-wrap text-sm leading-6">{{ report.conclusion }}</p>
                </div>
                <p v-if="!items.length && !report?.report && !report?.conclusion" class="px-5 pb-5 text-sm text-muted-foreground">Aucun résultat renseigné.</p>
            </section>
        </div>
    </AdminWrapper>
</template>
