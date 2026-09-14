<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
    Badge,
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Field,
    FieldLabel,
    Input,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Switch,
    Textarea,
} from '@/components'
import { AdminWrapper } from '../components'
import { ClinicalQueueService, LaboratoryService } from '@/services'
import { useVisits } from '@/composables'
import type { OrderItem, Visits } from '@/types'
import { ArrowLeft, FlaskConical, Save } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const route = useRoute()
const router = useRouter()
const orderItemId = computed(() => Number(route.params.orderItemId))
const loading = ref(true)
const saving = ref(false)
const entry = ref<any>(null)
const visit = ref<Visits | null>(null)
const selectedOrderItemIds = ref<number[]>([])
const createdSpecimen = ref<{
    reference: string
    container: string | null
    type: string | null
} | null>(null)
const specimenReferenceDialogOpen = ref(false)
const specimen = ref({ type: 'Sang', container: '', notes: '' })
const patient = computed(() => entry.value?.order?.visit?.patient)
const laboratoryItems = computed(() =>
    (visit.value?.orders ?? [])
        .flatMap((order) => order.items ?? [])
        .filter((item) => item.prestation_unit?.prestation?.module_type === 'laboratory'),
)
const { fetchVisit } = useVisits()

async function loadItem() {
    loading.value = true
    try {
        entry.value = await ClinicalQueueService.getItem('laboratory', orderItemId.value)
        const visitId = entry.value?.order?.visit?.id
        if (visitId) {
            visit.value = await fetchVisit(visitId)
            selectedOrderItemIds.value = [orderItemId.value]
        }
    } catch {
        toast.error('Impossible de charger la demande de prélèvement.')
        router.push({ name: 'admin.clinical.laboratory.queue', query: { refresh: String(Date.now()) } })
    } finally {
        loading.value = false
    }
}

function toggleOrderItem(orderItemId: number) {
    const item = laboratoryItems.value.find((currentItem) => currentItem.id === orderItemId)
    if (!item || item.workflow_status !== 'ready') return

    if (selectedOrderItemIds.value.includes(orderItemId)) {
        if (selectedOrderItemIds.value.length === 1) return
        selectedOrderItemIds.value = selectedOrderItemIds.value.filter((id) => id !== orderItemId)
        return
    }

    selectedOrderItemIds.value.push(orderItemId)
}

function orderItemLabel(item: OrderItem) {
    return item.prestation_unit?.prestation?.name ?? 'Analyse laboratoire'
}

async function collect() {
    if (!entry.value?.order?.visit?.id) return
    saving.value = true
    try {
        createdSpecimen.value = await LaboratoryService.createSpecimen({
            visit_id: entry.value.order.visit.id,
            order_item_ids: selectedOrderItemIds.value,
            type: specimen.value.type,
            container: specimen.value.container || null,
            notes: specimen.value.notes || null,
        })
        toast.success('Le prélèvement a bien été réalisé.')
        specimenReferenceDialogOpen.value = true
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible d’enregistrer le prélèvement.')
    } finally {
        saving.value = false
    }
}

onMounted(loadItem)
watch(() => route.params.orderItemId, loadItem)
</script>

<template>
    <AdminWrapper
        :title="patient?.full_name ?? 'Prélèvement'"
        :back="{ name: 'admin.clinical.laboratory.queue' }"
    >
        <template #actions
            ><Button
                variant="outline"
                class="gap-2"
                @click="router.push({ name: 'admin.clinical.laboratory.queue' })"
                ><ArrowLeft class="w-4 h-4" /> Retour à la file</Button
            ></template
        >
        <div v-if="loading" class="rounded-2xl border bg-card p-8 text-sm text-muted-foreground">
            Chargement...
        </div>
        <div v-else class="space-y-5">
            <div class="relative overflow-hidden rounded-2xl border bg-card">
                <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" />
                <div class="px-6 pb-6 -mt-8 flex items-end justify-between gap-4">
                    <div class="flex items-end gap-4">
                        <div
                            class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center shrink-0"
                        >
                            <FlaskConical class="w-7 h-7 text-primary" />
                        </div>
                        <div>
                            <h2 class="text-lg font-bold">{{ patient?.full_name ?? 'Patient' }}</h2>
                            <div class="flex gap-2 mt-1">
                                <code class="text-xs bg-background px-2 py-0.5 rounded"
                                    >Admission #{{ entry?.order?.visit?.id }}</code
                                ><Badge variant="outline">{{
                                    entry?.prestation_unit?.prestation?.name
                                }}</Badge>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <main class="max-w-2xl rounded-2xl border bg-card p-6 space-y-5">
                <div>
                    <h2 class="text-base font-semibold">Enregistrer le prélèvement</h2>
                    <p class="text-sm text-muted-foreground">
                        Regroupez ici les analyses réalisées avec le même prélèvement, puis
                        transmettez-les ensemble à la file d’analyse.
                    </p>
                </div>
                <Field
                    ><FieldLabel>Analyses concernées</FieldLabel>
                    <div class="space-y-2 rounded-lg border p-3">
                        <label
                            v-for="item in laboratoryItems"
                            :key="item.id"
                            class="flex items-center gap-3 rounded-md px-2 py-2 hover:bg-muted/50"
                            ><Switch
                                :model-value="selectedOrderItemIds.includes(item.id)"
                                :disabled="item.workflow_status !== 'ready' || (selectedOrderItemIds.length === 1 && selectedOrderItemIds.includes(item.id))"
                                @update:model-value="toggleOrderItem(item.id)"
                            /><span class="text-sm">{{ orderItemLabel(item) }}</span
                            ><Badge v-if="item.id === orderItemId" variant="outline" class="ml-auto"
                                >Ouverte</Badge
                            ><Badge v-else-if="item.workflow_status !== 'ready'" variant="secondary" class="ml-auto"
                                >Déjà prélevée</Badge
                            ></label
                        >
                    </div></Field
                >
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <Field
                        ><FieldLabel>Type d’échantillon</FieldLabel
                        ><Select v-model="specimen.type"
                            ><SelectTrigger><SelectValue /></SelectTrigger
                            ><SelectContent
                                ><SelectItem value="Sang">Sang</SelectItem
                                ><SelectItem value="LCR">LCR</SelectItem
                                ><SelectItem value="Salive">Salive</SelectItem
                                ><SelectItem value="Urine">Urine</SelectItem
                                ><SelectItem value="Selles">Selles</SelectItem
                                ><SelectItem value="Autre">Autre</SelectItem></SelectContent
                            ></Select
                        ></Field
                    ><Field
                        ><FieldLabel>Contenant(s)</FieldLabel
                        ><Input v-model="specimen.container" placeholder="Ex: tube sec, tube EDTA"
                    /></Field>
                </div>
                <Field
                    ><FieldLabel>Note de prélèvement</FieldLabel
                    ><Textarea v-model="specimen.notes" rows="5"
                /></Field>
                <div class="border-t pt-5 flex justify-end">
                    <Button :disabled="saving || !selectedOrderItemIds.length" @click="collect"
                        ><Save class="mr-2 w-4 h-4" /> Enregistrer le prélèvement</Button
                    >
                </div>
            </main>
        </div>
        <Dialog v-model:open="specimenReferenceDialogOpen">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle>Prélèvement enregistré</DialogTitle>
                    <DialogDescription
                        >Notez cette référence sur le ou les tubes avant de
                        poursuivre.</DialogDescription
                    >
                </DialogHeader>
                <div class="rounded-xl border bg-muted/40 px-5 py-6 text-center">
                    <p class="text-xs uppercase tracking-wide text-muted-foreground">
                        Référence du tube
                    </p>
                    <p class="mt-2 font-mono text-3xl font-bold tracking-wider text-primary">
                        {{ createdSpecimen?.reference }}
                    </p>
                    <p v-if="createdSpecimen?.container" class="mt-3 text-sm text-muted-foreground">
                        {{ createdSpecimen.container }}
                    </p>
                </div>
                <DialogFooter>
                    <Button @click="router.push({ name: 'admin.clinical.laboratory.queue', query: { refresh: String(Date.now()) } })"
                        >Retourner à la file</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
