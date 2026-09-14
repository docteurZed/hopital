<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
    Badge,
    Button,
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
const conclusion = ref('')
const parameterValues = ref<Record<number, string | boolean>>({})
const patient = computed(() => entry.value?.order?.visit?.patient)
const imaging = computed(() => entry.value?.imaging_report)
const examParameters = computed(
    () => entry.value?.prestation_unit?.prestation?.exam_parameters ?? [],
)

function inputType(fieldType: string) {
    return fieldType === 'number' ? 'number' : 'text'
}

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
        conclusion.value = item.imaging_report?.conclusion ?? ''
        const savedValues = new Map((item.imaging_report?.items ?? []).map((value: any) => [value.parameter_id ?? value.parameter_key, value.value]))
        parameterValues.value = Object.fromEntries(examParameters.value.map((parameter: any) => [parameter.id, savedValues.get(parameter.id) ?? savedValues.get(parameter.field_key) ?? '']))
    } catch {
        toast.error('Impossible de charger le compte-rendu.')
        router.push({ name: 'admin.clinical.imaging.queue' })
    } finally {
        loading.value = false
    }
}

async function save(validate = false) {
    if (imaging.value?.validated_at) {
        toast.error('Ce compte-rendu a déjà été validé et ne peut pas être modifié.')
        return
    }
    saving.value = true
    try {
        await ImagingService.saveReport(orderItemId.value, {
            report: examParameters.value.length ? null : report.value || null,
            conclusion: examParameters.value.length ? conclusion.value || null : null,
            items: examParameters.value.length ? examParameters.value.map((parameter: any) => ({
                parameter_id: parameter.id,
                parameter_key: parameter.field_key,
                parameter_label: parameter.label,
                value: parameterValues.value[parameter.id] ?? null,
                unit: parameter.unit ?? null,
            })) : undefined,
        })
        if (validate) {
            await ImagingService.validateReport(orderItemId.value)
            toast.success('Compte-rendu validé.')
            router.push({ name: 'admin.clinical.imaging.queue' })
        } else {
            toast.success('Compte-rendu enregistré.')
            await loadReport()
        }
    } catch {
        toast.error('Impossible d’enregistrer le compte-rendu.')
    } finally {
        saving.value = false
    }
}

onMounted(loadReport)
</script>

<template>
    <AdminWrapper
        :title="patient?.full_name ?? 'Compte-rendu imagerie'"
        :back="{ name: 'admin.clinical.imaging.queue' }"
    >
        <template #actions
            ><Button
                variant="outline"
                class="gap-2"
                @click="router.push({ name: 'admin.clinical.imaging.queue' })"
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
                    <div class="flex items-end gap-4 min-w-0">
                        <div
                            class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center"
                        >
                            <span class="text-lg font-bold text-primary">{{
                                patient?.full_name?.slice(0, 2).toUpperCase() ?? '—'
                            }}</span>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold truncate">{{ patient?.full_name ?? 'Patient' }}</h2>
                            <div class="flex gap-2 mt-1 flex-wrap">
                                <code class="text-xs bg-background px-2 py-0.5 rounded"
                                    >Admission #{{ entry?.order?.visit?.id }}</code
                                ><Badge variant="outline">{{
                                    entry?.prestation_unit?.prestation?.name
                                }}</Badge>
                            </div>
                        </div>
                    </div>
                    <Badge :variant="imaging?.validated_at ? 'default' : 'outline'">{{ imaging?.validated_at ? 'Validé' : 'À valider' }}</Badge>
                </div>
            </div>
            <main class="rounded-2xl border bg-card p-5 sm:p-6 space-y-5">
                    <div>
                        <h2 class="text-base font-semibold">Compte-rendu</h2>
                        <p class="text-sm text-muted-foreground">
                            Saisissez les constatations et la conclusion radiologique.
                        </p>
                    </div>
                    <section
                        v-if="examParameters.length"
                        class="space-y-4"
                    >
                        <div
                            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <h2 class="text-base font-semibold">Paramètres de l’examen</h2>
                                <p class="text-sm text-muted-foreground">Valeurs renseignées pour chaque paramètre de l’examen.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3 border-b pb-2 text-sm font-semibold">
                            <h3>Paramètre</h3>
                            <h3>Valeur</h3>
                        </div>
                        <div class="space-y-3">
                            <Field v-for="parameter in examParameters" :key="parameter.id"
                                class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center rounded-lg bg-muted/40 p-4"
                                ><FieldLabel
                                    >{{ parameter.label
                                    }}<span v-if="parameter.unit" class="text-muted-foreground">
                                        ({{ parameter.unit }})</span
                                    ></FieldLabel
                                ><Select
                                    v-if="parameter.field_type === 'select'"
                                    v-model="parameterValues[parameter.id] as string"
                                    :disabled="Boolean(imaging?.validated_at)"
                                    ><SelectTrigger
                                        ><SelectValue placeholder="Choisir" /></SelectTrigger
                                    ><SelectContent
                                        ><SelectItem
                                            v-for="option in parameter.options"
                                            :key="option"
                                            :value="option"
                                            >{{ option }}</SelectItem
                                        ></SelectContent
                                    ></Select
                                ><label
                                    v-else-if="parameter.field_type === 'boolean'"
                                    class="flex items-center gap-2 text-sm"
                                    ><Switch
                                        :model-value="Boolean(parameterValues[parameter.id])"
                                        :disabled="Boolean(imaging?.validated_at)"
                                        @update:model-value="
                                            (value) => (parameterValues[parameter.id] = value)
                                        "
                                    />
                                    Oui</label
                                ><Input
                                    v-else
                                    v-model="parameterValues[parameter.id] as string"
                                    :type="inputType(parameter.field_type)"
                                    :disabled="Boolean(imaging?.validated_at)"
                            /></Field>
                        </div>
                    </section>
                    <Field v-if="!examParameters.length"
                        ><FieldLabel>Rapport</FieldLabel
                        ><Textarea
                            v-model="report"
                            rows="16"
                            :disabled="Boolean(imaging?.validated_at)"
                            placeholder="Constatations, interprétation et conclusion..."
                    /></Field>
                            <Field v-else
                            ><FieldLabel>Conclusion</FieldLabel
                            ><Textarea
                                v-model="conclusion"
                                rows="7"
                                :disabled="Boolean(imaging?.validated_at)"
                                placeholder="Conclusion de l’examen..."
                            /></Field>
                    <div v-if="!imaging?.validated_at" class="border-t pt-5 flex justify-end gap-2">
                        <Button variant="outline" :disabled="saving" @click="save()"
                            ><Save class="mr-2 w-4 h-4" /> Enregistrer</Button
                        ><Button :disabled="saving || (examParameters.length ? !conclusion.trim() : !report.trim())" @click="save(true)"
                            ><Check class="mr-2 w-4 h-4" /> Valider le compte-rendu</Button
                        >
                    </div>
            </main>
        </div>
    </AdminWrapper>
</template>
