<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import {
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Field,
    FieldError,
    FieldLabel,
    Input,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Spinner,
    Switch,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    Textarea,
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import {
    Activity,
    Cake,
    ChevronLeft,
    Eye,
    Hash,
    Pencil,
    Plus,
    Ruler,
    Save,
    Search,
    Text,
    ToggleRight,
    Trash,
    X,
} from 'lucide-vue-next'
import { useConstantes } from '@/composables'
import {
    type Constantes as ConstanteRecord,
    type ConstanteDto,
    type ConstanteRange,
    type RangeFormItem,
    type AgeUnit,
    type GenderFormValue,
    type PeriodEnum,
    PermissionEnum,
} from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'
import { slugify } from '@/lib/utils'

const auth = useAuthStore()

const {
    constantes,
    loading,
    fetchConstantes,
    createConstante,
    updateConstante,
    deleteConstante,
    toggleConstanteStatus,
    validationErrors,
    meta,
    stats,
    query
} = useConstantes()

// ------- Conversion des âges -------
const AGE_UNIT_TO_DAYS: Record<AgeUnit, number> = {
    days: 1,
    weeks: 7,
    months: 30,
    years: 365,
}

const AGE_UNIT_LABELS: Record<AgeUnit, string> = {
    days: 'Jours',
    weeks: 'SA',
    months: 'Mois',
    years: 'Années',
}

const GENDER_LABELS: Record<GenderFormValue, string> = {
    both: 'Tous',
    male: 'Homme',
    female: 'Femme',
}

function ageToDays(value: number | null, unit: AgeUnit): number {
    if (value === null || Number.isNaN(value)) return 0
    return Math.round(value * AGE_UNIT_TO_DAYS[unit])
}

// Choisit la plus grande unité qui divise le nombre de jours sans reste (affichage plus lisible)
function pickDisplayUnit(days: number): AgeUnit {
    if (days !== 0 && days % 365 === 0) return 'years'
    if (days !== 0 && days % 30 === 0) return 'months'
    return 'days'
}

function daysToDisplayValue(days: number, unit: AgeUnit): number {
    return Math.round((days / AGE_UNIT_TO_DAYS[unit]) * 100) / 100
}

function formatAgeDays(days: number | null, period: PeriodEnum = 'postnatal'): string {
    if (days === null) return '∞'

    if (period === 'fetal') {
        const weeks = Math.round((days / AGE_UNIT_TO_DAYS.weeks) * 10) / 10
        return `${weeks} SA`
    }

    const unit = pickDisplayUnit(days)
    return `${daysToDisplayValue(days, unit)} ${AGE_UNIT_LABELS[unit].toLowerCase()}`
}

// ------- Conversion null <-> undefined pour le composant Input -------
function toInputNumber(value: number | null): number | undefined {
    return value === null ? undefined : value
}

function updateRangeNumber(
    range: RangeFormItem,
    key: 'min_age_value' | 'max_age_value' | 'reference_min' | 'reference_max' | 'reference_value',
    value: string | number
) {
    if (value === '' || value === undefined || value === null) {
        range[key] = null
        return
    }

    const num = typeof value === 'number' ? value : Number(value)
    range[key] = Number.isNaN(num) ? null : num
}

// ------- Table state -------
const tableSearch = ref('')

// ------- Status toggle dialog -------
const statusDialogOpen = ref(false)
const constanteToToggle = ref<ConstanteRecord | null>(null)
const togglingStatus = ref(false)

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const constanteToDelete = ref<ConstanteRecord | null>(null)
const deleting = ref(false)

// ------- Create / Edit / View dialog -------
const constanteDialogOpen = ref(false)
const constanteDialogMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedConstante = ref<ConstanteRecord | null>(null)
const submitting = ref(false)

const defaultFormState = (): ConstanteDto => ({
    code: '',
    name: '',
    unit: '',
    description: '',
    is_active: false,
    ranges: [],
})

const form = ref<ConstanteDto>(defaultFormState())
const formErrors = ref<Record<string, string>>({})

// ------- Ranges (tranches d'âge) -------
const rangeForms = ref<RangeFormItem[]>([])
const rangeErrors = ref<Record<number, Record<string, string>>>({})

function newRange(): RangeFormItem {
    return {
        gender: 'both',
        period: 'postnatal',
        min_age_value: 0,
        min_age_unit: 'years',
        max_age_value: null,
        max_age_unit: 'years',
        reference_type: 'range',
        reference_min: null,
        reference_max: null,
        reference_value: null,
    }
}

function onPeriodChange(range: RangeFormItem) {
    if (range.period === 'fetal') {
        range.min_age_unit = 'weeks'
        range.max_age_unit = 'weeks'
    } else {
        range.min_age_unit = 'years'
        range.max_age_unit = 'years'
    }
}

function addRange() {
    rangeForms.value.push(newRange())
}

function removeRange(index: number) {
    rangeForms.value.splice(index, 1)
    delete rangeErrors.value[index]
}

function populateRanges(ranges: ConstanteRange[] = []) {
    rangeForms.value = ranges.map((r) => {
        const minUnit = r.period === 'fetal' ? 'weeks' : pickDisplayUnit(r.min_age_days)
        const maxUnit = r.max_age_days !== null
            ? (r.period === 'fetal' ? 'weeks' : pickDisplayUnit(r.max_age_days))
            : 'years'

        return {
            id: r.id,
            gender: r.gender ?? 'both',
            period: r.period,
            min_age_value: daysToDisplayValue(r.min_age_days, minUnit),
            min_age_unit: minUnit,
            max_age_value: r.max_age_days !== null ? daysToDisplayValue(r.max_age_days, maxUnit) : null,
            max_age_unit: maxUnit,
            reference_type: r.reference_type,
            reference_min: r.reference_min,
            reference_max: r.reference_max,
            reference_value: r.reference_value,
        }
    })
}

function buildRangesPayload(): ConstanteRange[] {
    return rangeForms.value.map((range) => ({
        id: range.id,
        gender: range.gender === 'both' ? null : range.gender,
        period: range.period,
        min_age_days: ageToDays(range.min_age_value, range.min_age_unit),
        max_age_days: range.max_age_value !== null ? ageToDays(range.max_age_value, range.max_age_unit) : null,
        reference_type: range.reference_type,
        reference_min: range.reference_type === 'range' ? range.reference_min : null,
        reference_max: range.reference_type === 'range' ? range.reference_max : null,
        reference_value: range.reference_type === 'value' ? range.reference_value : null,
    }))
}

function validateRanges(): boolean {
    rangeErrors.value = {}
    let valid = true

    rangeForms.value.forEach((range, index) => {
        const errors: Record<string, string> = {}
        const minDays = ageToDays(range.min_age_value, range.min_age_unit)
        const maxDays = range.max_age_value !== null ? ageToDays(range.max_age_value, range.max_age_unit) : null

        if (range.min_age_value === null || range.min_age_value < 0) {
            errors.min_age = 'Âge minimum invalide.'
        }

        if (maxDays !== null && maxDays < minDays) {
            errors.max_age = 'L\'âge maximum doit être supérieur à l\'âge minimum.'
        }

        if (
            range.reference_min !== null &&
            range.reference_max !== null &&
            range.reference_min > range.reference_max
        ) {
            errors.reference = 'La valeur de référence min. doit être inférieure à la valeur max.'
        }

        if (Object.keys(errors).length > 0) {
            rangeErrors.value[index] = errors
            valid = false
        }

        if (range.reference_type === 'range') {
            if (
                range.reference_min !== null &&
                range.reference_max !== null &&
                range.reference_min > range.reference_max
            ) {
                errors.reference = 'La valeur de référence min. doit être inférieure à la valeur max.'
            }
        } else {
            if (range.reference_value === null) {
                errors.reference = 'La valeur de référence est obligatoire.'
            }
        }
    })

    return valid
}

function resetForm() {
    form.value = defaultFormState()
    formErrors.value = {}
    rangeForms.value = []
    rangeErrors.value = {}
    codeManuallyEdited.value = false
}

function populateForm(constante: ConstanteRecord) {
    form.value = {
        code: constante.code ?? '',
        name: constante.name ?? '',
        unit: constante.unit ?? '',
        description: constante.description ?? '',
        is_active: constante.is_active ?? false,
        ranges: constante.ranges ?? [],
    }
    formErrors.value = {}
    populateRanges(constante.ranges ?? [])
    codeManuallyEdited.value = true
}

function validateForm() {
    formErrors.value = {}

    if (!form.value.name.trim()) {
        formErrors.value.name = 'Le nom est obligatoire.'
    } else if (form.value.name.trim().length > 255) {
        formErrors.value.name = 'Le nom ne doit pas dépasser 255 caractères.'
    }

    if (!form.value.code.trim()) {
        formErrors.value.code = 'Le code est obligatoire.'
    } else if (form.value.code.trim().length > 50) {
        formErrors.value.code = 'Le code ne doit pas dépasser 50 caractères.'
    }

    if (!form.value.unit.trim()) {
        formErrors.value.unit = 'L\'unité est obligatoire.'
    }

    const rangesValid = validateRanges()

    return Object.keys(formErrors.value).length === 0 && rangesValid
}

function submitSearch() {
    const normalizedSearch = tableSearch.value.trim()

    fetchConstantes({
        search: normalizedSearch,
        page: 1,
    })
}

function onSearchInput(value: string) {
    tableSearch.value = value

    if (value.trim() !== '') return

    fetchConstantes({
        search: '',
        page: 1,
    })
}

function openAdd() {
    selectedConstante.value = null
    constanteDialogMode.value = 'create'
    resetForm()
    constanteDialogOpen.value = true
}

function openView(constante: ConstanteRecord) {
    selectedConstante.value = constante
    constanteDialogMode.value = 'view'
    constanteDialogOpen.value = true
}

function openEdit(constante: ConstanteRecord) {
    selectedConstante.value = constante
    constanteDialogMode.value = 'edit'
    populateForm(constante)
    constanteDialogOpen.value = true
}

function closeConstanteDialog() {
    constanteDialogOpen.value = false
    constanteDialogMode.value = null
    selectedConstante.value = null
    submitting.value = false
    resetForm()
}

// ------- Slug automatique -------
const codeManuallyEdited = ref(false)

watch(() => form.value.name, (newName) => {
    if (codeManuallyEdited.value) return
    form.value.code = slugify(newName)
})

function onCodeInput() {
    if (form.value.code.trim() === '') {
        codeManuallyEdited.value = false
        return
    }

    codeManuallyEdited.value = true
}

function regenerateCodeFromName() {
    codeManuallyEdited.value = false
    form.value.code = slugify(form.value.name)
}

function openToggleStatus(constante: ConstanteRecord) {
	constanteToToggle.value = constante
	statusDialogOpen.value = true
}

async function confirmToggleStatus() {
	if (!constanteToToggle.value) return

	togglingStatus.value = true

	try {
		const nextState = !constanteToToggle.value.is_active
		await toggleConstanteStatus(constanteToToggle.value.id, nextState)
		toast.success(nextState ? 'Constante activée.' : 'Constante désactivée.')
		statusDialogOpen.value = false
		constanteToToggle.value = null
	} catch {
		toast.error('Une erreur est survenue.')
	} finally {
		togglingStatus.value = false
	}
}

function openDelete(constante: ConstanteRecord) {
    constanteToDelete.value = constante
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    if (!constanteToDelete.value) return

    deleting.value = true

    try {
        await deleteConstante(constanteToDelete.value.id)
        toast.success('Constante supprimée avec succès.')
        deleteDialogOpen.value = false
        constanteToDelete.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deleting.value = false
    }
}

async function submitForm() {
    if (submitting.value) return
    if (!validateForm()) return

    const payload: ConstanteDto = {
        name: form.value.name.trim(),
        code: form.value.code.trim() || '',
        unit: form.value.unit.trim() || '',
        description: form.value.description.trim() || '',
        is_active: form.value.is_active || false,
        ranges: buildRangesPayload(),
    }

    submitting.value = true

    try {
        if (constanteDialogMode.value === 'create') {
            await createConstante(payload)
            toast.success('Constante créée avec succès.')
        } else if (constanteDialogMode.value === 'edit' && selectedConstante.value) {
            await updateConstante(selectedConstante.value.id, payload)
            toast.success('Constante mise à jour avec succès.')
        }

        await fetchConstantes()
        closeConstanteDialog()
    } catch (e) {
        console.log(e)
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    tableSearch.value = query.value.search ?? ''
    await fetchConstantes()
})
</script>

<template>
    <AdminWrapper title="Constantes">
        <template #actions>
            <AdminListToolbar :search="tableSearch" placeholder="Nom, Date..." action-label="Ajouter une constante"
                @update:search="onSearchInput" @search="submitSearch" @action="openAdd" />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <Activity class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
                    <Activity class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-emerald-500">{{ stats.active }}</p>
                <p class="text-xs text-muted-foreground">Actives</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950 flex items-center justify-center mb-1">
                    <Activity class="w-4 h-4 text-rose-500" />
                </div>
                <p class="text-2xl font-bold leading-none text-rose-500">{{ stats.inactive }}</p>
                <p class="text-xs text-muted-foreground">Inactives</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Constante
                        </TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Code
                        </TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Unité
                        </TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
							Statut
						</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Actions
                        </TableHead>
                    </TableRow>
                </TableHeader>

                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in 8" :key="i" class="animate-pulse border-b border-border/50">
                            <TableCell v-for="col in 6" :key="col">
                                <div class="h-4 bg-muted rounded-full"
                                    :style="{ width: Math.random() * 40 + 40 + '%' }" />
                            </TableCell>
                        </TableRow>
                    </template>

                    <template v-else>
                        <TableRow v-for="row in constantes" :key="row.id"
                            class="group border-b border-border/50 hover:bg-muted/10 transition-colors">
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-8 h-8 rounded-lg bg-primary/10 dark:bg-primary/90 flex items-center justify-center">
                                        <Activity class="w-4 h-4 text-primary dark:text-white" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold">{{ row.name }}</p>
                                    </div>
                                </div>
                            </TableCell>

                            <TableCell>
                                <code
                                    class="text-xs bg-muted px-2 py-0.5 rounded font-mono text-muted-foreground">{{ row.code }}</code>
                            </TableCell>

                            <TableCell>
                                <p class="text-sm text-muted-foreground">{{ row.unit || '—' }}</p>
                            </TableCell>

                            <TableCell>
								<div class="flex items-center gap-2">
									<Switch :model-value="row.is_active"
										@update:model-value="() => openToggleStatus(row)" />
									<span class="text-xs font-medium"
										:class="row.is_active ? 'text-emerald-500' : 'text-muted-foreground'">
										{{ row.is_active ? 'Active' : 'Inactive' }}
									</span>
								</div>
							</TableCell>

                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button v-if="auth.can(PermissionEnum.VIEW_CONSTANTES)" variant="ghost" size="icon"
                                        class="h-8 w-8" @click="openView(row)" title="Voir">
                                        <Eye class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button v-if="auth.can(PermissionEnum.UPDATE_CONSTANTES)" variant="ghost"
                                        size="icon" class="h-8 w-8" @click="openEdit(row)" title="Modifier">
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button v-if="auth.can(PermissionEnum.DELETE_CONSTANTES)" variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
                                        @click="openDelete(row)" title="Supprimer">
                                        <Trash class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>

                        <TableRow v-if="constantes.length === 0">
                            <TableCell :colspan="5" class="text-center py-4 text-muted-foreground">
                                <div class="flex flex-col items-center gap-2">
                                    <div class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center">
                                        <Search class="w-6 h-6 opacity-30" />
                                    </div>
                                    <p class="text-muted-foreground">Aucun résultat disponible</p>
                                </div>
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :total="meta?.total ?? 0" :current-page="meta?.current_page ?? 1"
            :last-page="meta?.last_page ?? 1" :per-page="meta?.per_page ?? 10"
            @page-change="(page) => fetchConstantes({ page })"
            @per-page-change="(perPage) => fetchConstantes({ per_page: perPage, page: 1 })" />
    </AdminWrapper>

    <!-- Dialog unique : create / edit / view -->
    <Dialog v-model:open="constanteDialogOpen">
        <DialogContent class="sm:max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{ constanteDialogMode === 'create'
                        ? 'Nouvelle constante'
                        : constanteDialogMode === 'edit'
                            ? 'Modifier la constante'
                            : 'Détails de la constante'
                    }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    {{ constanteDialogMode === 'view'
                        ? 'Consultez les informations de la constante.'
                        : 'Renseignez les informations de la constante.' }}
                </DialogDescription>
            </DialogHeader>

            <template v-if="constanteDialogMode === 'view'">
                <div class="space-y-4">
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Text class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Nom</p>
                            <p class="text-sm font-semibold">{{ selectedConstante?.name || '—' }}</p>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Hash class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Code</p>
                            <p class="text-sm font-semibold">{{ selectedConstante?.code || '—' }}</p>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Ruler class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Unité</p>
                            <p class="text-sm font-semibold">{{ selectedConstante?.unit || '—' }}</p>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
						<ToggleRight class="w-4 h-4 mt-1 text-muted-foreground" />
						<div>
							<p class="text-xs text-muted-foreground">Statut</p>
							<p class="text-sm font-semibold"
								:class="selectedConstante?.is_active ? 'text-emerald-500' : 'text-destructive'">{{
									selectedConstante?.is_active ? 'Actif' : 'Inactif' }}</p>
						</div>
					</div>
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Text class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Description</p>
                            <p class="text-sm font-semibold">{{ selectedConstante?.description || '—' }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card p-4">
                        <p class="text-xs text-muted-foreground mb-3">Tranches de référence</p>

                        <div v-if="!selectedConstante?.ranges?.length" class="text-sm text-muted-foreground">
                            Aucune tranche définie.
                        </div>

                        <div v-else class="space-y-2">
                            <div v-for="(r, i) in selectedConstante.ranges" :key="r.id ?? i"
                                class="flex flex-wrap items-center gap-6 text-sm border rounded-lg p-2">
                                <span class="px-2 py-0.5 rounded bg-muted text-xs font-medium">
                                    {{ GENDER_LABELS[r.gender ?? 'both'] }}
                                </span>

                                <span v-if="r.period === 'fetal'"
                                    class="px-2 py-0.5 rounded bg-violet-50 dark:bg-violet-950 text-violet-600 text-xs font-medium">
                                    Fœtal
                                </span>

                                <span class="text-muted-foreground">
                                    {{ formatAgeDays(r.min_age_days, r.period) }} - {{ formatAgeDays(r.max_age_days,
                                    r.period) }}
                                </span>

                                <span class="font-mono text-xs">
                                    <template v-if="r.reference_type === 'value'">
                                        = {{ r.reference_value ?? '—' }}
                                    </template>
                                    <template v-else>
                                        [{{ r.reference_min ?? '—' }} ; {{ r.reference_max ?? '—' }}]
                                    </template>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <template v-else>
                <div class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <Field>
                            <FieldLabel>Nom
                                <span class="text-destructive text-xs">*</span>
                            </FieldLabel>
                            <Input v-model="form.name" placeholder="Nom de la constante" />
                            <FieldError v-if="formErrors.name">{{ formErrors.name }}</FieldError>
                            <FieldError v-else-if="validationErrors?.name?.[0]">{{ validationErrors.name[0] }}
                            </FieldError>
                        </Field>

                        <Field>
                            <div class="flex items-center justify-between">
                                <FieldLabel>Code
                                    <span class="text-destructive text-xs">*</span>
                                </FieldLabel>
                                <button v-if="codeManuallyEdited" type="button"
                                    class="text-xs text-muted-foreground hover:text-foreground underline underline-offset-2"
                                    @click="regenerateCodeFromName">
                                    Régénérer depuis le nom
                                </button>
                            </div>
                            <Input v-model="form.code" placeholder="Généré automatiquement à partir du nom"
                                @input="onCodeInput" />
                            <FieldError v-if="formErrors.code">{{ formErrors.code }}</FieldError>
                            <FieldError v-else-if="validationErrors?.code?.[0]">{{ validationErrors.code[0] }}
                            </FieldError>
                        </Field>

                        <Field>
                            <FieldLabel>Unité
                                <span class="text-destructive text-xs">*</span>
                            </FieldLabel>
                            <Input v-model="form.unit" placeholder="Unité de la constante" />
                            <FieldError v-if="formErrors.unit">{{ formErrors.unit }}</FieldError>
                            <FieldError v-else-if="validationErrors?.unit?.[0]">
                                {{ validationErrors.unit[0] }}
                            </FieldError>
                        </Field>

                        <Field>
							<FieldLabel>Statut</FieldLabel>
							<div class="h-10 px-3 rounded-xl border flex items-center justify-between">
								<span class="text-sm text-muted-foreground">
									{{ form.is_active ? 'Actif' : 'Inactif' }}
								</span>
								<Switch v-model="form.is_active" />
							</div>
						</Field>

                        <Field class="md:col-span-2">
                            <FieldLabel>Description</FieldLabel>
                            <Textarea v-model="form.description" placeholder="Description de la constante" />
                            <FieldError v-if="formErrors.description">
                                {{ formErrors.description }}</FieldError>
                            <FieldError v-else-if="validationErrors?.description?.[0]">{{
                                validationErrors.description[0] }}
                            </FieldError>
                        </Field>
                    </div>

                    <!-- Tranches de référence -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <FieldLabel class="mb-0">Tranches de référence (âge / genre)</FieldLabel>
                            <Button type="button" variant="outline" size="sm" class="gap-1" @click="addRange">
                                <Plus class="w-3.5 h-3.5" />
                                Ajouter une tranche
                            </Button>
                        </div>

                        <div v-if="rangeForms.length === 0"
                            class="text-sm text-muted-foreground border border-dashed rounded-xl p-4 text-center">
                            Aucune tranche définie. Cliquez sur "Ajouter une tranche" pour en créer une.
                        </div>

                        <div v-for="(range, index) in rangeForms" :key="index"
                            class="rounded-xl border p-3 space-y-3 relative">
                            <Button type="button" variant="ghost" size="icon"
                                class="absolute top-2 right-2 h-7 w-7 text-destructive hover:text-destructive hover:bg-destructive/10"
                                @click="removeRange(index)" title="Supprimer la tranche">
                                <X class="w-3.5 h-3.5" />
                            </Button>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pr-8">
                                <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2">
                                    <Field>
                                        <FieldLabel class="text-xs">Genre</FieldLabel>
                                        <Select v-model="range.gender">
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="both">Tous</SelectItem>
                                                <SelectItem value="male">Homme</SelectItem>
                                                <SelectItem value="female">Femme</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>
                                </div>

                                <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2">
                                    <Field>
                                        <FieldLabel class="text-xs">Période</FieldLabel>
                                        <Select v-model="range.period" @update:model-value="onPeriodChange(range)">
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="postnatal">Postnatal</SelectItem>
                                                <SelectItem value="fetal">Fœtal</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>
                                </div>

                                <Field>
                                    <FieldLabel class="text-xs">Âge minimum</FieldLabel>
                                    <div class="flex gap-1.5">
                                        <Input type="number" min="0" class="flex-1"
                                            :model-value="toInputNumber(range.min_age_value)"
                                            @update:model-value="(v) => updateRangeNumber(range, 'min_age_value', v)" />
                                        <Select v-model="range.min_age_unit">
                                            <SelectTrigger class="w-24 shrink-0">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <template v-if="range.period === 'fetal'">
                                                    <SelectItem value="weeks">SA</SelectItem>
                                                </template>
                                                <template v-else>
                                                    <SelectItem value="days">Jours</SelectItem>
                                                    <SelectItem value="months">Mois</SelectItem>
                                                    <SelectItem value="years">Années</SelectItem>
                                                </template>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <FieldError v-if="rangeErrors[index]?.min_age">
                                        {{ rangeErrors[index].min_age }}
                                    </FieldError>
                                </Field>

                                <Field>
                                    <FieldLabel class="text-xs">Âge maximum (optionnel)</FieldLabel>
                                    <div class="flex gap-1.5">
                                        <Input type="number" min="0" class="flex-1" placeholder="Illimité"
                                            :model-value="toInputNumber(range.max_age_value)"
                                            @update:model-value="(v) => updateRangeNumber(range, 'max_age_value', v)" />
                                        <Select v-model="range.max_age_unit">
                                            <SelectTrigger class="w-24 shrink-0">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <template v-if="range.period === 'fetal'">
                                                    <SelectItem value="weeks">SA</SelectItem>
                                                </template>
                                                <template v-else>
                                                    <SelectItem value="days">Jours</SelectItem>
                                                    <SelectItem value="months">Mois</SelectItem>
                                                    <SelectItem value="years">Années</SelectItem>
                                                </template>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <FieldError v-if="rangeErrors[index]?.max_age">
                                        {{ rangeErrors[index].max_age }}
                                    </FieldError>
                                </Field>

                                <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <Field>
                                        <FieldLabel class="text-xs">Type de référence</FieldLabel>
                                        <Select v-model="range.reference_type">
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="range">Plage (min - max)</SelectItem>
                                                <SelectItem value="value">Valeur unique</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>
                                </div>

                                <template v-if="range.reference_type === 'range'">
                                    <Field>
                                        <FieldLabel class="text-xs">Valeur de référence min.</FieldLabel>
                                        <Input type="number" step="0.01"
                                            :model-value="toInputNumber(range.reference_min)"
                                            @update:model-value="(v) => updateRangeNumber(range, 'reference_min', v)" />
                                    </Field>
                                    <Field>
                                        <FieldLabel class="text-xs">Valeur de référence max.</FieldLabel>
                                        <Input type="number" step="0.01"
                                            :model-value="toInputNumber(range.reference_max)"
                                            @update:model-value="(v) => updateRangeNumber(range, 'reference_max', v)" />
                                    </Field>
                                </template>
                                <template v-else>
                                    <Field class="md:col-span-2">
                                        <FieldLabel class="text-xs">Valeur de référence</FieldLabel>
                                        <Input type="number" step="0.01"
                                            :model-value="toInputNumber(range.reference_value)"
                                            @update:model-value="(v) => updateRangeNumber(range, 'reference_value', v)" />
                                    </Field>
                                </template>

                            </div>
                            <FieldError v-if="rangeErrors[index]?.reference">
                                {{ rangeErrors[index].reference }}
                            </FieldError>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <Button variant="outline" type="button" class="gap-2" @click="closeConstanteDialog">
                            <ChevronLeft class="w-4 h-4" />
                            Retour
                        </Button>

                        <Button class="gap-2" :disabled="submitting" @click="submitForm">
                            <template v-if="submitting">
                                <Spinner class="w-4 h-4 text-white" />
                                {{ constanteDialogMode === 'create' ? 'Création en cours...' : 'Envoi en cours...' }}
                            </template>
                            <template v-else>
                                <Save class="w-4 h-4" />
                                {{ constanteDialogMode === 'create'
                                    ? 'Créer la constante'
                                    : 'Enregistrer les modifications' }}
                            </template>
                        </Button>
                    </div>
                </div>
            </template>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="deleteDialogOpen">
        <DialogContent class="max-w-sm">
            <DialogHeader>
                <DialogTitle class="text-base">Supprimer cette constante ?</DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de supprimer
                    <span class="font-semibold text-foreground">{{ constanteToDelete?.name }}</span>.
                    Cette action est irréversible.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 mt-2">
                <Button variant="outline" class="flex-1" @click="deleteDialogOpen = false">Annuler</Button>
                <Button variant="destructive" class="flex-1 gap-2" @click="confirmDelete" :disabled="deleting">
                    <span v-if="deleting">Suppression...</span>
                    <span v-else>Supprimer</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="statusDialogOpen">
		<DialogContent class="max-w-sm">
			<DialogHeader>
				<DialogTitle class="text-base">
					{{ constanteToToggle?.is_active ? 'Désactiver cette constante ?' : 'Activer cette constante ?' }}
				</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					Confirmez la mise à jour du statut pour
					<span class="font-semibold text-foreground">{{ constanteToToggle?.name }}</span>.
				</DialogDescription>
			</DialogHeader>
			<DialogFooter class="gap-2 mt-2">
				<Button variant="outline" class="flex-1" @click="statusDialogOpen = false">Annuler</Button>
				<Button class="flex-1 gap-2" @click="confirmToggleStatus" :disabled="togglingStatus">
					<span v-if="togglingStatus">Traitement...</span>
					<span v-else>{{ constanteToToggle?.is_active ? 'Désactiver' : 'Activer' }}</span>
				</Button>
			</DialogFooter>
		</DialogContent>
	</Dialog>
</template>