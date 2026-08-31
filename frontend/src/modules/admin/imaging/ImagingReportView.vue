<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Badge, Button } from '@/components'
import { AdminWrapper } from '../components'
import { ClinicalQueueService } from '@/services'
import { ArrowLeft, CheckCircle2, FileText, ScanLine, UserRound } from 'lucide-vue-next'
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
                        </div>
                    </div>
                    <Badge :variant="report?.validated_at ? 'default' : 'outline'">{{ report?.validated_at ? 'Validé' : 'À valider' }}</Badge>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="rounded-2xl border bg-card p-4">
                    <UserRound class="w-4 h-4 text-slate-500 mb-2" />
                    <p class="text-sm font-semibold truncate">{{ patient?.full_name ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">Patient</p>
                </div>
                <div class="rounded-2xl border bg-card p-4">
                    <FileText class="w-4 h-4 text-blue-600 mb-2" />
                    <p class="text-sm font-semibold truncate">{{ examName }}</p>
                    <p class="text-xs text-muted-foreground">Examen</p>
                </div>
                <div class="rounded-2xl border bg-card p-4">
                    <CheckCircle2 class="w-4 h-4 text-emerald-600 mb-2" />
                    <p class="text-sm font-semibold truncate">{{ validatedAt ?? 'Non validé' }}</p>
                    <p class="text-xs text-muted-foreground">{{ validatedAt ? `Par ${validatorName}` : 'Validation en attente' }}</p>
                </div>
            </div>

            <section class="rounded-2xl border bg-card p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b pb-4 mb-4">
                    <div>
                        <h2 class="text-base font-semibold">Compte-rendu</h2>
                        <p class="text-sm text-muted-foreground">Lecture seule pour les utilisateurs autorisés à voir l’imagerie.</p>
                    </div>
                    <Badge :variant="report?.validated_at ? 'default' : 'outline'">{{ report?.validated_at ? `${validatedAt} · ${validatorName}` : 'Non validé' }}</Badge>
                </div>
                <p class="whitespace-pre-wrap text-sm leading-6">{{ report?.report || 'Aucun compte-rendu renseigné.' }}</p>
            </section>
        </div>
    </AdminWrapper>
</template>
