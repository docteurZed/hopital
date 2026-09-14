<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import {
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
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components'
import { AdminWrapper } from '../components'
import { ExamParametersService, type ExamParameter, PrestationsService } from '@/services'
import { Activity, ClipboardList, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

type AgeUnit = 'days' | 'months' | 'years'
const AGE_UNIT_DAYS: Record<AgeUnit, number> = { days: 1, months: 30, years: 365 }
const GENDER_LABELS: Record<'male' | 'female' | 'both', string> = {
    both: 'Tous',
    male: 'Homme',
    female: 'Femme',
}

// Le formulaire manipule l'âge dans l'unité choisie par l'utilisateur ; seule la valeur
// convertie en jours (min_age_days/max_age_days) est envoyée au backend.
interface RangeForm {
    gender: 'male' | 'female' | 'both'
    min_age_unit: AgeUnit
    min_age_value?: number
    max_age_unit: AgeUnit
    max_age_value?: number
    reference_min?: number
    reference_max?: number
    reference_text?: string
}

function emptyRange(): RangeForm {
    return {
        gender: 'both',
        min_age_unit: 'years',
        min_age_value: undefined,
        max_age_unit: 'years',
        max_age_value: undefined,
        reference_min: undefined,
        reference_max: undefined,
        reference_text: undefined,
    }
}

function daysToUnitValue(days: number | null | undefined): {
    unit: AgeUnit
    value: number | undefined
} {
    if (days === null || days === undefined) return { unit: 'years', value: undefined }
    if (days !== 0 && days % 365 === 0) return { unit: 'years', value: days / 365 }
    if (days !== 0 && days % 30 === 0) return { unit: 'months', value: days / 30 }
    return { unit: 'days', value: days }
}

function unitValueToDays(unit: AgeUnit, value: number | undefined): number | null {
    if (value === undefined || value === null || Number.isNaN(value)) return null
    return Math.round(value * AGE_UNIT_DAYS[unit])
}

function humanAge(days: number): string {
    if (days !== 0 && days % 365 === 0) return `${days / 365} an${days / 365 > 1 ? 's' : ''}`
    if (days !== 0 && days % 30 === 0) return `${days / 30} mois`
    return `${days} j`
}

const props = defineProps<{ module: 'laboratory' | 'imaging' }>()
const prestationId = ref('')
const prestations = ref<any[]>([])
const parameters = ref<ExamParameter[]>([])
const loading = ref(false)
const dialogOpen = ref(false)
const editingId = ref<number | null>(null)
const form = ref({
    field_key: '',
    label: '',
    field_type: 'number' as ExamParameter['field_type'],
    optionsText: '',
    unit: '',
    is_required: false,
    sort_order: 0,
    ranges: [] as RangeForm[],
})

const filteredPrestations = computed(() =>
    prestations.value.filter((prestation) => prestation.module_type === props.module),
)
const parametersWithRanges = computed(() => parameters.value.filter((parameter) => (parameter.ranges?.length ?? 0) > 0).length)

function rangeSummary(parameter: ExamParameter): string {
    const ranges = parameter.ranges ?? []
    if (!ranges.length)
        return parameter.reference_min !== null || parameter.reference_max !== null
            ? `${parameter.reference_min ?? '—'} - ${parameter.reference_max ?? '—'}`
            : '—'
    return ranges
        .map((range) => {
            const genderLabel = GENDER_LABELS[range.gender]
            let ageLabel = ''
            if (range.min_age_days != null && range.max_age_days != null)
                ageLabel = ` (${humanAge(range.min_age_days)}–${humanAge(range.max_age_days)})`
            else if (range.min_age_days != null) ageLabel = ` (≥ ${humanAge(range.min_age_days)})`
            else if (range.max_age_days != null) ageLabel = ` (≤ ${humanAge(range.max_age_days)})`
            const bounds =
                range.reference_text ||
                `${range.reference_min ?? '—'}–${range.reference_max ?? '—'}`
            return `${genderLabel}${ageLabel}: ${bounds}`
        })
        .join(' · ')
}

async function loadPrestations() {
    const response = await PrestationsService.getAll({ page: 1, per_page: 100 })
    prestations.value = response.data
}

async function loadParameters() {
    if (!prestationId.value) {
        parameters.value = []
        return
    }
    loading.value = true
    try {
        parameters.value = await ExamParametersService.getAll(Number(prestationId.value))
    } catch {
        toast.error('Impossible de charger les paramètres.')
    } finally {
        loading.value = false
    }
}

function openCreate() {
    editingId.value = null
    form.value = {
        field_key: '',
        label: '',
        field_type: 'number',
        optionsText: '',
        unit: '',
        is_required: false,
        sort_order: parameters.value.length,
        ranges: [emptyRange()],
    }
    dialogOpen.value = true
}

function openEdit(parameter: ExamParameter) {
    editingId.value = parameter.id
    form.value = {
        field_key: parameter.field_key,
        label: parameter.label,
        field_type: parameter.field_type,
        optionsText: parameter.options.join(', '),
        unit: parameter.unit ?? '',
        is_required: parameter.is_required,
        sort_order: parameter.sort_order,
        ranges: parameter.ranges?.map((range) => {
            const min = daysToUnitValue(range.min_age_days)
            const max = daysToUnitValue(range.max_age_days)
            return {
                gender: range.gender,
                min_age_unit: min.unit,
                min_age_value: min.value,
                max_age_unit: max.unit,
                max_age_value: max.value,
                reference_min: range.reference_min ?? undefined,
                reference_max: range.reference_max ?? undefined,
                reference_text: range.reference_text ?? undefined,
            }
        }) ?? [emptyRange()],
    }
    dialogOpen.value = true
}

function validateRanges(): boolean {
    for (const range of form.value.ranges) {
        if (
            range.reference_min !== undefined &&
            range.reference_max !== undefined &&
            range.reference_min > range.reference_max
        ) {
            toast.error('La limite basse doit être inférieure ou égale à la limite haute.')
            return false
        }
        const minDays = unitValueToDays(range.min_age_unit, range.min_age_value)
        const maxDays = unitValueToDays(range.max_age_unit, range.max_age_value)
        if (minDays !== null && maxDays !== null && minDays > maxDays) {
            toast.error('L’âge minimum doit être inférieur ou égal à l’âge maximum.')
            return false
        }
    }
    return true
}

async function save() {
    if (!prestationId.value || !form.value.field_key.trim() || !form.value.label.trim()) {
        toast.error('Le code et le libellé sont obligatoires.')
        return
    }
    if (form.value.field_type === 'number' && !validateRanges()) return
    const payload = {
        prestation_id: Number(prestationId.value),
        field_key: form.value.field_key.trim(),
        label: form.value.label.trim(),
        field_type: form.value.field_type,
        options:
            form.value.field_type === 'select'
                ? form.value.optionsText
                      .split(',')
                      .map((option) => option.trim())
                      .filter(Boolean)
                : [],
        unit: form.value.unit || null,
        reference_min: null,
        reference_max: null,
        is_required: form.value.is_required,
        sort_order: form.value.sort_order,
        ranges:
            form.value.field_type === 'number'
                ? form.value.ranges.map((range) => ({
                      gender: range.gender,
                      min_age_days: unitValueToDays(range.min_age_unit, range.min_age_value),
                      max_age_days: unitValueToDays(range.max_age_unit, range.max_age_value),
                      reference_min: range.reference_min ?? null,
                      reference_max: range.reference_max ?? null,
                      reference_text: range.reference_text || null,
                  }))
                : [],
    }
    try {
        if (editingId.value) await ExamParametersService.update(editingId.value, payload)
        else await ExamParametersService.create(payload)
        dialogOpen.value = false
        await loadParameters()
        toast.success('Paramètre enregistré.')
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible d’enregistrer le paramètre.')
    }
}

async function remove(parameter: ExamParameter) {
    if (!confirm(`Supprimer « ${parameter.label} » ?`)) return
    try {
        await ExamParametersService.delete(parameter.id)
        await loadParameters()
        toast.success('Paramètre supprimé.')
    } catch {
        toast.error('Impossible de supprimer le paramètre.')
    }
}

function addRange() {
    form.value.ranges.push(emptyRange())
}
function removeRange(index: number) {
    form.value.ranges.splice(index, 1)
}

watch(prestationId, loadParameters)
watch(
    () => props.module,
    () => {
        prestationId.value = ''
        parameters.value = []
        dialogOpen.value = false
    },
)
onMounted(loadPrestations)
</script>

<template>
    <AdminWrapper title="Modèles d’examens">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1"><Activity class="w-4 h-4 text-slate-500" /></div><p class="text-2xl font-bold leading-none">{{ filteredPrestations.length }}</p><p class="text-xs text-muted-foreground">Prestations du module</p></div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-950 flex items-center justify-center mb-1"><ClipboardList class="w-4 h-4 text-sky-600" /></div><p class="text-2xl font-bold leading-none">{{ parameters.length }}</p><p class="text-xs text-muted-foreground">Paramètres configurés</p></div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950 flex items-center justify-center mb-1"><Search class="w-4 h-4 text-amber-600" /></div><p class="text-2xl font-bold leading-none text-amber-600">{{ parametersWithRanges }}</p><p class="text-xs text-muted-foreground">Paramètres avec références</p></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_auto] gap-3 mb-6 items-end">
            <Field
                ><FieldLabel>Prestation</FieldLabel
                ><Select v-model="prestationId"
                    ><SelectTrigger
                        ><SelectValue placeholder="Choisir une prestation" /></SelectTrigger
                    ><SelectContent
                        ><SelectItem
                            v-for="prestation in filteredPrestations"
                            :key="prestation.id"
                            :value="String(prestation.id)"
                            >{{ prestation.name }}</SelectItem
                        ></SelectContent
                    ></Select
                ></Field
            ><Button :disabled="!prestationId" class="gap-2" @click="openCreate"
                ><Plus class="w-4 h-4" /> Ajouter un paramètre</Button
            >
        </div>
        <div
            v-if="!prestationId"
            class="rounded-2xl border border-dashed py-12 text-center text-sm text-muted-foreground"
        >
            Choisissez une prestation pour configurer son modèle de résultats.
        </div>
        <div v-else class="rounded-2xl border overflow-hidden shadow-sm">
            <Table
                ><TableHeader
                    ><TableRow class="bg-muted/20"
                        ><TableHead>Libellé</TableHead><TableHead>Type</TableHead
                        ><TableHead>Unité</TableHead><TableHead>Normes (sexe / âge)</TableHead
                        ><TableHead>Obligatoire</TableHead><TableHead>Actions</TableHead></TableRow
                    ></TableHeader
                ><TableBody
                    ><TableRow v-if="loading"
                        ><TableCell colspan="6" class="py-8 text-center text-muted-foreground"
                            >Chargement...</TableCell
                        ></TableRow
                    ><template v-else
                        ><TableRow v-for="parameter in parameters" :key="parameter.id"
                            ><TableCell
                                ><p class="font-medium">{{ parameter.label }}</p>
                                <code class="text-xs text-muted-foreground">{{
                                    parameter.field_key
                                }}</code></TableCell
                            ><TableCell>{{ parameter.field_type }}</TableCell
                            ><TableCell>{{ parameter.unit ?? '—' }}</TableCell
                            ><TableCell class="max-w-xs whitespace-normal text-xs">{{
                                rangeSummary(parameter)
                            }}</TableCell
                            ><TableCell>{{ parameter.is_required ? 'Oui' : 'Non' }}</TableCell
                            ><TableCell
                                ><div class="flex gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        title="Modifier"
                                        @click="openEdit(parameter)"
                                        ><Pencil class="w-4 h-4" /></Button
                                    ><Button
                                        variant="ghost"
                                        size="icon"
                                        title="Supprimer"
                                        @click="remove(parameter)"
                                        ><Trash2 class="w-4 h-4 text-destructive"
                                    /></Button></div></TableCell></TableRow
                        ><TableRow v-if="!parameters.length"
                            ><TableCell colspan="6" class="py-8 text-center text-muted-foreground"
                                >Aucun paramètre configuré.</TableCell
                            ></TableRow
                        ></template
                    ></TableBody
                ></Table
            >
        </div>
        <Dialog v-model:open="dialogOpen"
            ><DialogContent class="sm:max-w-3xl max-h-[90vh] overflow-y-auto"
                ><DialogHeader
                    ><DialogTitle>{{
                        editingId ? 'Modifier le paramètre' : 'Ajouter un paramètre'
                    }}</DialogTitle
                    ><DialogDescription
                        >Ces données prérempliront le résultat de cette
                        prestation.</DialogDescription
                    ></DialogHeader
                >
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <Field
                        ><FieldLabel>Code</FieldLabel
                        ><Input v-model="form.field_key" placeholder="Ex: hemoglobine" /></Field
                    ><Field
                        ><FieldLabel>Libellé</FieldLabel
                        ><Input v-model="form.label" placeholder="Ex: Hémoglobine" /></Field
                    ><Field
                        ><FieldLabel>Type de résultat</FieldLabel
                        ><Select v-model="form.field_type"
                            ><SelectTrigger><SelectValue /></SelectTrigger
                            ><SelectContent
                                ><SelectItem value="number">Nombre</SelectItem
                                ><SelectItem value="text">Texte</SelectItem
                                ><SelectItem value="boolean">Oui / Non</SelectItem
                                ><SelectItem value="select">Liste</SelectItem></SelectContent
                            ></Select
                        ></Field
                    ><Field
                        ><FieldLabel>Unité</FieldLabel
                        ><Input v-model="form.unit" placeholder="Ex: g/dL" /></Field
                    ><Field v-if="form.field_type === 'select'" class="sm:col-span-2"
                        ><FieldLabel>Options</FieldLabel
                        ><Input
                            v-model="form.optionsText"
                            placeholder="Option A, Option B" /></Field
                    ><Field
                        ><FieldLabel>Ordre</FieldLabel
                        ><Input v-model.number="form.sort_order" type="number" min="0" /></Field
                    ><label class="flex items-center gap-3 text-sm pt-6"
                        ><Switch v-model="form.is_required" /> Obligatoire</label
                    >
                </div>
                <div v-if="form.field_type === 'number'" class="mt-6 border-t pt-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-semibold">Valeurs de référence</h3>
                            <p class="text-xs text-muted-foreground">
                                Configurez les bornes par sexe et tranche d’âge. Une valeur saisie
                                en dehors de ces bornes sera automatiquement signalée comme
                                anormale.
                            </p>
                        </div>
                        <Button variant="outline" size="sm" class="gap-2" @click="addRange"
                            ><Plus class="w-4 h-4" /> Ajouter une plage</Button
                        >
                    </div>
                    <div
                        v-for="(range, index) in form.ranges"
                        :key="index"
                        class="grid grid-cols-1 sm:grid-cols-6 gap-3 rounded-lg bg-muted/40 p-3"
                    >
                        <Field class="sm:col-span-2"
                            ><FieldLabel>Sexe</FieldLabel
                            ><Select v-model="range.gender"
                                ><SelectTrigger><SelectValue /></SelectTrigger
                                ><SelectContent
                                    ><SelectItem value="both">Tous</SelectItem
                                    ><SelectItem value="male">Homme</SelectItem
                                    ><SelectItem value="female">Femme</SelectItem></SelectContent
                                ></Select
                            ></Field
                        ><Field class="sm:col-span-2"
                            ><FieldLabel>Âge min.</FieldLabel>
                            <div class="flex gap-2">
                                <Input
                                    v-model.number="range.min_age_value"
                                    type="number"
                                    min="0"
                                    placeholder="Aucun"
                                /><Select v-model="range.min_age_unit"
                                    ><SelectTrigger class="w-28"><SelectValue /></SelectTrigger
                                    ><SelectContent
                                        ><SelectItem value="days">Jours</SelectItem
                                        ><SelectItem value="months">Mois</SelectItem
                                        ><SelectItem value="years"
                                            >Années</SelectItem
                                        ></SelectContent
                                    ></Select
                                >
                            </div></Field
                        ><Field class="sm:col-span-2"
                            ><FieldLabel>Âge max.</FieldLabel>
                            <div class="flex gap-2">
                                <Input
                                    v-model.number="range.max_age_value"
                                    type="number"
                                    min="0"
                                    placeholder="Aucun"
                                /><Select v-model="range.max_age_unit"
                                    ><SelectTrigger class="w-28"><SelectValue /></SelectTrigger
                                    ><SelectContent
                                        ><SelectItem value="days">Jours</SelectItem
                                        ><SelectItem value="months">Mois</SelectItem
                                        ><SelectItem value="years"
                                            >Années</SelectItem
                                        ></SelectContent
                                    ></Select
                                >
                            </div></Field
                        ><Field class="sm:col-span-2"
                            ><FieldLabel>Limite basse</FieldLabel
                            ><Input
                                v-model.number="range.reference_min"
                                type="number"
                                step="0.001"
                                placeholder="Min" /></Field
                        ><Field class="sm:col-span-2"
                            ><FieldLabel>Limite haute</FieldLabel
                            ><Input
                                v-model.number="range.reference_max"
                                type="number"
                                step="0.001"
                                placeholder="Max" /></Field
                        ><Field class="sm:col-span-2"
                            ><FieldLabel>Référence texte</FieldLabel
                            ><Input v-model="range.reference_text" placeholder="Optionnel"
                        /></Field>
                        <div class="sm:col-span-6 flex justify-end">
                            <Button
                                variant="ghost"
                                size="icon"
                                title="Retirer cette plage"
                                @click="removeRange(index)"
                                ><Trash2 class="w-4 h-4 text-destructive"
                            /></Button>
                        </div>
                    </div>
                </div>
                <DialogFooter
                    ><Button variant="outline" @click="dialogOpen = false">Annuler</Button
                    ><Button @click="save">Enregistrer</Button></DialogFooter
                ></DialogContent
            ></Dialog
        >
    </AdminWrapper>
</template>
