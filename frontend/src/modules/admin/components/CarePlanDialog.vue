<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Button, CustomSelect, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Popover, PopoverTrigger, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Switch, Textarea } from '@/components'
import { CareService, MedicationsService, PrestationUnitsService } from '@/services'
import { CalendarPlus, ChevronsUpDown, Pencil, Pill } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const props = defineProps<{ visitId: number; encounterId?: number | null; orderItemId: number; patientName?: string | null; prestationUnits?: any[] }>()
const emit = defineEmits<{ created: [] }>()
const open = defineModel<boolean>('open', { default: false })
const saving = ref(false)
const medications = ref<any[]>([])
const remotePrestationUnits = ref<any[]>([])
const medicationSearchTimer = ref<ReturnType<typeof setTimeout> | null>(null)
const prestationSearchTimer = ref<ReturnType<typeof setTimeout> | null>(null)
const form = ref<{ prestationUnitId: string; medicationId: string; medicationName: string; medicationSource: 'center' | 'patient'; frequency: string; timeLabels: string; scheduledAt: string; dose: string; instructions: string }>({ prestationUnitId: '', medicationId: '', medicationName: '', medicationSource: 'center', frequency: '', timeLabels: 'H0', scheduledAt: '', dose: '', instructions: '' })
const prestationOptions = computed(() => (remotePrestationUnits.value.length ? remotePrestationUnits.value : props.prestationUnits ?? []).map((item) => ({ value: String(item.id), label: `${item.prestation?.name ?? `Prestation #${item.id}`} · ${item.unit?.name ?? 'Unité'}` })))
const medicationOptions = computed(() => medications.value.map((medication) => ({ value: String(medication.id), label: medication.name ?? medication.brand?.name ?? medication.dci?.name ?? `Médicament #${medication.id}` })))
const selectedPrestationLabel = computed(() => prestationOptions.value.find((option) => option.value === form.value.prestationUnitId)?.label ?? 'Choisir une prestation de soin')
const selectedMedicationLabel = computed(() => medicationOptions.value.find((option) => option.value === form.value.medicationId)?.label ?? 'Choisir dans le catalogue')

function reset() {
    form.value = { prestationUnitId: '', medicationId: '', medicationName: '', medicationSource: 'center', frequency: '', timeLabels: 'H0', scheduledAt: new Date().toISOString().slice(0, 16), dose: '', instructions: '' }
}
function occurrenceDate(label: string, index: number) {
    const date = new Date(form.value.scheduledAt)
    const hours = label.match(/^H(\d+)$/i)
    const days = label.match(/^J(\d+)$/i)
    const weeks = label.match(/^S(\d+)$/i)
    const months = label.match(/^M(\d+)$/i)
    if (hours) date.setHours(date.getHours() + Number(hours[1]))
    else if (days) date.setDate(date.getDate() + Math.max(0, Number(days[1]) - 1))
    else if (weeks) date.setDate(date.getDate() + Math.max(0, Number(weeks[1]) - 1) * 7)
    else if (months) {
        const day = date.getDate()
        date.setDate(1)
        date.setMonth(date.getMonth() + Math.max(0, Number(months[1]) - 1))
        date.setDate(Math.min(day, new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate()))
    }
    else date.setMinutes(date.getMinutes() + index)
    return date.toISOString()
}
const occurrenceLabels = computed(() => form.value.timeLabels.split(',').map((label) => label.trim().toUpperCase()).filter(Boolean))
const occurrencePreview = computed(() => occurrenceLabels.value.map((label, index) => ({ label, date: occurrenceDate(label, index) })))
function formatOccurrenceDate(value: string) {
    if (Number.isNaN(new Date(value).getTime())) return 'Date à définir'
    return new Date(value).toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' })
}
async function submit() {
    const labels = occurrenceLabels.value
    if (!form.value.prestationUnitId || !form.value.scheduledAt || !labels.length || (form.value.medicationSource === 'center' && !form.value.medicationId) || (form.value.medicationSource === 'patient' && !form.value.medicationName.trim())) { toast.error('Renseignez la prestation, le médicament et au moins un repère d’exécution.'); return }
    saving.value = true
    try {
        await CareService.createPlan(props.visitId, {
            encounter_id: props.encounterId ?? null,
            order_item_id: props.orderItemId,
            prestation_unit_id: Number(form.value.prestationUnitId),
            title: 'Protocole de soin',
            medication_id: form.value.medicationId ? Number(form.value.medicationId) : null,
            medication_source: form.value.medicationSource,
            medication_name: form.value.medicationSource === 'patient' ? form.value.medicationName.trim() : null,
            frequency: form.value.frequency || null,
            instructions: form.value.instructions || null,
            occurrences: labels.map((label, index) => ({ scheduled_at: occurrenceDate(label, index), time_label: label, dose: form.value.dose || null, instructions: form.value.instructions || null })),
        })
        open.value = false
        emit('created')
        toast.success('Protocole de soin enregistré.')
    } catch (error: any) { toast.error(error?.message ?? 'Impossible d’enregistrer le protocole.') }
    finally { saving.value = false }
}
function searchRemote(kind: 'medication' | 'prestation', query: string) {
    const timer = kind === 'medication' ? medicationSearchTimer : prestationSearchTimer
    if (timer.value) clearTimeout(timer.value)
    timer.value = setTimeout(async () => {
        try {
            if (kind === 'medication') {
                medications.value = (await MedicationsService.searchActiveMedications(query, 1, 30)).data
            } else {
                remotePrestationUnits.value = (await PrestationUnitsService.getAll({ page: 1, per_page: 30, search: query, priced_only: true, module_type: 'care' })).data
            }
        } catch { /* conserver les options déjà visibles */ }
    }, 250)
}
watch(open, (isOpen) => { if (isOpen) { reset(); searchRemote('prestation', ''); searchRemote('medication', '') } })
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-3xl max-h-[90vh] overflow-y-auto">
            <DialogHeader><DialogTitle>Prescrire un protocole de soin</DialogTitle><DialogDescription>{{ patientName ? `Patient : ${patientName}. ` : '' }}Définissez la prestation, le médicament et le calendrier d’exécution.</DialogDescription></DialogHeader>
            <div class="space-y-5 pt-2">
                <Field><FieldLabel>Prestation facturable</FieldLabel><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal"><span class="truncate">{{ selectedPrestationLabel }}</span><ChevronsUpDown class="h-4 w-4 shrink-0 opacity-50" /></Button></PopoverTrigger><CustomSelect :options="prestationOptions" :model-value="form.prestationUnitId" searchable remote-search search-placeholder="Rechercher une prestation..." @search="(query) => searchRemote('prestation', query)" @update:model-value="(value) => (form.prestationUnitId = String(value))" /></Popover></Field>
                <div class="flex items-center justify-between gap-4 rounded-xl border bg-muted/20 p-3"><div><p class="text-sm font-medium">Médicament du centre</p><p class="text-xs text-muted-foreground">Désactivez pour saisir un médicament apporté par le patient.</p></div><Switch :model-value="form.medicationSource === 'center'" @update:model-value="(value) => { form.medicationSource = value ? 'center' : 'patient'; form.medicationId = '' }" /></div>
                <template v-if="form.medicationSource === 'center'"><div v-if="form.medicationId" class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5"><div class="flex min-w-0 items-center gap-2"><Pill class="h-4 w-4 shrink-0 text-violet-600" /><span class="truncate text-sm font-semibold">{{ selectedMedicationLabel }}</span></div><Button variant="ghost" size="icon" class="h-8 w-8" title="Modifier le médicament" @click="form.medicationId = ''"><Pencil class="h-3.5 w-3.5" /></Button></div><Popover v-else><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal"><span class="truncate">Choisir dans le catalogue</span><ChevronsUpDown class="h-4 w-4 shrink-0 opacity-50" /></Button></PopoverTrigger><CustomSelect :options="medicationOptions" :model-value="form.medicationId" searchable remote-search search-placeholder="Rechercher un médicament..." @search="(query) => searchRemote('medication', query)" @update:model-value="(value) => (form.medicationId = String(value))" /></Popover></template><Field v-else><FieldLabel>Médicament apporté par le patient</FieldLabel><Input v-model="form.medicationName" placeholder="Nom du médicament, DCI ou présentation" /></Field>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2"><Field><FieldLabel>Dose</FieldLabel><Input v-model="form.dose" placeholder="Ex : 500 mg, 1 comprimé" /></Field><Field><FieldLabel>Posologie</FieldLabel><Input v-model="form.frequency" placeholder="Ex : 1 comprimé matin et soir" /></Field></div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2"><Field><FieldLabel>Moments de prise / exécution</FieldLabel><Input v-model="form.timeLabels" placeholder="H0, J1, S1 ou M1" /><p class="text-xs text-muted-foreground">H = heure, J = jour, S = semaine, M = mois. Exemple : J1, J2, S1, S2 ou M1, M2.</p><div v-if="occurrencePreview.length" class="mt-2 space-y-1 rounded-lg border bg-muted/20 p-2"><div v-for="occurrence in occurrencePreview" :key="`${occurrence.label}-${occurrence.date}`" class="flex items-center justify-between gap-2 text-xs"><span class="rounded-full bg-primary/10 px-2 py-0.5 font-semibold text-primary">{{ occurrence.label }}</span><span class="text-muted-foreground">{{ formatOccurrenceDate(occurrence.date) }}</span></div></div></Field><Field><FieldLabel>Première occurrence</FieldLabel><Input v-model="form.scheduledAt" type="datetime-local" /></Field></div>
                <Field><FieldLabel>Instructions</FieldLabel><Textarea v-model="form.instructions" rows="4" placeholder="Consignes particulières du protocole..." /></Field>
            </div>
            <DialogFooter><Button variant="outline" @click="open = false">Annuler</Button><Button :disabled="saving" @click="submit"><CalendarPlus class="mr-2 h-4 w-4" />{{ saving ? 'Enregistrement...' : 'Prescrire le protocole' }}</Button></DialogFooter>
        </DialogContent>
    </Dialog>
</template>
