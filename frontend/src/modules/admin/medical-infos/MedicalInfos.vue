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
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import {
    ChevronLeft,
    Eye,
    Group,
    Hash,
    ListPlus,
    Pencil,
    Plus,
    Save,
    Search,
    Shield,
    ShieldAlert,
    ShieldCheck,
    ShieldX,
    ToggleRight,
    Trash,
    X,
} from 'lucide-vue-next'
import { useMedicalInfos } from '@/composables'
import { type MedicalInfos as MedicalInfosRecord, type MedicalInfosDto, PermissionEnum } from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'
import { slugify } from '@/lib/utils'

const auth = useAuthStore()

const {
    medicalInfos,
    loading,
    fetchMedicalInfos,
    createMedicalInfo,
    updateMedicalInfo,
    deleteMedicalInfo,
    toggleMedicalInfoStatus,
    validationErrors,
    meta,
    stats,
    query
} = useMedicalInfos()

// ------- Référentiel des types -------
type MedicalInfoType = MedicalInfosDto['type']

const TYPE_OPTIONS: Array<{ value: MedicalInfoType; label: string }> = [
    { value: 'text', label: 'Texte court' },
    { value: 'long_text', label: 'Texte long' },
    { value: 'number', label: 'Nombre' },
    { value: 'boolean', label: 'Oui / Non' },
    { value: 'date', label: 'Date' },
    { value: 'select', label: 'Liste déroulante' },
    { value: 'multi_select', label: 'Sélection multiple' },
]

const TYPE_LABELS: Record<MedicalInfoType, string> = TYPE_OPTIONS.reduce(
    (acc, t) => ({ ...acc, [t.value]: t.label }),
    {} as Record<MedicalInfoType, string>
)

function typeRequiresOptions(type: MedicalInfoType): boolean {
    return type === 'select' || type === 'multi_select'
}

// ------- Table state -------
const tableSearch = ref('')

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const medicalInfoToDelete = ref<MedicalInfosRecord | null>(null)
const deleting = ref(false)

// ------- Status toggle dialog -------
const statusDialogOpen = ref(false)
const medicalInfoToToggle = ref<MedicalInfosRecord | null>(null)
const togglingStatus = ref(false)

// ------- Create / Edit / View dialog -------
const medicalInfoDialogOpen = ref(false)
const medicalInfoDialogMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedMedicalInfo = ref<MedicalInfosRecord | null>(null)
const submitting = ref(false)

const defaultFormState = (): MedicalInfosDto => ({
    code: '',
    label: '',
    type: 'text',
    options: [],
    group: '',
    is_active: true,
})

const form = ref<MedicalInfosDto>(defaultFormState())
const formErrors = ref<Record<string, string>>({})

const showOptionsEditor = computed(() => typeRequiresOptions(form.value.type))

// ------- Gestion des options (select / multi_select) -------
const newOptionInput = ref('')

function addOption() {
    const value = newOptionInput.value.trim()
    if (!value) return

    // Évite les doublons (insensible à la casse)
    const exists = form.value.options.some((o) => o.toLowerCase() === value.toLowerCase())
    if (exists) {
        toast.error('Cette option existe déjà.')
        return
    }

    form.value.options = [...form.value.options, value]
    newOptionInput.value = ''
}

function removeOption(index: number) {
    form.value.options = form.value.options.filter((_, i) => i !== index)
}

function onOptionInputKeydown(e: KeyboardEvent) {
    if (e.key === 'Enter') {
        e.preventDefault()
        addOption()
    }
}

// Si on bascule vers un type qui n'a pas besoin d'options, on les vide
// (évite d'envoyer des options orphelines pour un type "text" par ex.)
watch(() => form.value.type, (newType) => {
    if (!typeRequiresOptions(newType)) {
        form.value.options = []
    }
})

// ------- Slug automatique pour le code -------
const codeManuallyEdited = ref(false)

watch(() => form.value.label, (newLabel) => {
    if (codeManuallyEdited.value) return
    form.value.code = slugify(newLabel)
})

function onCodeInput() {
    if (form.value.code.trim() === '') {
        codeManuallyEdited.value = false
        return
    }
    codeManuallyEdited.value = true
}

function regenerateCodeFromLabel() {
    codeManuallyEdited.value = false
    form.value.code = slugify(form.value.label)
}

function resetForm() {
    form.value = defaultFormState()
    formErrors.value = {}
    newOptionInput.value = ''
    codeManuallyEdited.value = false
}

function populateForm(medicalInfo: MedicalInfosRecord) {
    form.value = {
        code: medicalInfo.code ?? '',
        label: medicalInfo.label ?? '',
        type: medicalInfo.type ?? 'text',
        options: medicalInfo.options ?? [],
        group: medicalInfo.group ?? '',
        is_active: medicalInfo.is_active ?? false,
    }
    formErrors.value = {}
    newOptionInput.value = ''
    codeManuallyEdited.value = true
}

function validateForm() {
    formErrors.value = {}

    if (!form.value.label.trim()) {
        formErrors.value.label = 'Le label est obligatoire.'
    } else if (form.value.label.trim().length > 255) {
        formErrors.value.label = 'Le label ne doit pas dépasser 255 caractères.'
    }

    if (!form.value.code.trim()) {
        formErrors.value.code = 'Le code est obligatoire.'
    } else if (form.value.code.trim().length > 255) {
        formErrors.value.code = 'Le code ne doit pas dépasser 255 caractères.'
    }

    if (!form.value.type) {
        formErrors.value.type = 'Le type est obligatoire.'
    }

    if (typeRequiresOptions(form.value.type) && form.value.options.length < 2) {
        formErrors.value.options = 'Ajoutez au moins deux options pour ce type de champ.'
    }

    return Object.keys(formErrors.value).length === 0
}

function submitSearch() {
    const normalizedSearch = tableSearch.value.trim()
    fetchMedicalInfos({ search: normalizedSearch, page: 1 })
}

function onSearchInput(value: string) {
    tableSearch.value = value
    if (value.trim() !== '') return
    fetchMedicalInfos({ search: '', page: 1 })
}

function openAdd() {
    selectedMedicalInfo.value = null
    medicalInfoDialogMode.value = 'create'
    resetForm()
    medicalInfoDialogOpen.value = true
}

function openView(medicalInfo: MedicalInfosRecord) {
    selectedMedicalInfo.value = medicalInfo
    medicalInfoDialogMode.value = 'view'
    medicalInfoDialogOpen.value = true
}

function openEdit(medicalInfo: MedicalInfosRecord) {
    selectedMedicalInfo.value = medicalInfo
    medicalInfoDialogMode.value = 'edit'
    populateForm(medicalInfo)
    medicalInfoDialogOpen.value = true
}

function closeMedicalInfoDialog() {
    medicalInfoDialogOpen.value = false
    medicalInfoDialogMode.value = null
    selectedMedicalInfo.value = null
    submitting.value = false
    resetForm()
}

function openDelete(medicalInfo: MedicalInfosRecord) {
    medicalInfoToDelete.value = medicalInfo
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    if (!medicalInfoToDelete.value) return

    deleting.value = true

    try {
        await deleteMedicalInfo(medicalInfoToDelete.value.id)
        toast.success('Information médicale supprimée.')
        deleteDialogOpen.value = false
        medicalInfoToDelete.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deleting.value = false
    }
}

function openToggleStatus(medicalInfo: MedicalInfosRecord) {
    medicalInfoToToggle.value = medicalInfo
    statusDialogOpen.value = true
}

async function confirmToggleStatus() {
    if (!medicalInfoToToggle.value) return

    togglingStatus.value = true

    try {
        const nextState = !medicalInfoToToggle.value.is_active
        await toggleMedicalInfoStatus(medicalInfoToToggle.value.id, nextState)
        toast.success(nextState ? 'Information médicale activée.' : 'Information médicale désactivée.')
        statusDialogOpen.value = false
        medicalInfoToToggle.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        togglingStatus.value = false
    }
}

async function submitForm() {
    if (submitting.value) return
    if (!validateForm()) return

    const payload: MedicalInfosDto = {
        code: form.value.code.trim(),
        label: form.value.label.trim(),
        type: form.value.type,
        options: typeRequiresOptions(form.value.type) ? form.value.options : [],
        group: form.value.group.trim(),
        is_active: form.value.is_active,
    }

    submitting.value = true

    try {
        if (medicalInfoDialogMode.value === 'create') {
            await createMedicalInfo(payload)
            toast.success('Information médicale créée avec succès.')
        } else if (medicalInfoDialogMode.value === 'edit' && selectedMedicalInfo.value) {
            await updateMedicalInfo(selectedMedicalInfo.value.id, payload)
            toast.success('Information médicale mise à jour avec succès.')
        }

        await fetchMedicalInfos()
        closeMedicalInfoDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    tableSearch.value = query.value.search ?? ''
    await fetchMedicalInfos()
})
</script>

<template>
    <AdminWrapper title="Informations médicales">
        <template #actions>
            <AdminListToolbar :search="tableSearch" placeholder="Nom, Code, Numéro..."
                action-label="Ajouter une information médicale" @update:search="onSearchInput" @search="submitSearch"
                @action="openAdd" />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <ShieldAlert class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
                    <ShieldCheck class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-emerald-500">{{ stats.active }}</p>
                <p class="text-xs text-muted-foreground">Actives</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950 flex items-center justify-center mb-1">
                    <ShieldX class="w-4 h-4 text-rose-500" />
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
                            Information médicale
                        </TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Code
                        </TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Type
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
                        <TableRow v-for="row in medicalInfos" :key="row.id"
                            class="group border-b border-border/50 hover:bg-muted/10 transition-colors">
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-8 h-8 rounded-lg bg-primary/10 dark:bg-primary/90 flex items-center justify-center">
                                        <Shield class="w-4 h-4 text-primary dark:text-white" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold">{{ row.label }}</p>
                                    </div>
                                </div>
                            </TableCell>

                            <TableCell>
                                <code
                                    class="text-xs bg-muted px-2 py-0.5 rounded font-mono text-muted-foreground">{{ row.code }}</code>
                            </TableCell>

                            <TableCell class="text-sm text-muted-foreground">
                                {{ TYPE_LABELS[row.type] }}</TableCell>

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
                                    <Button v-if="auth.can(PermissionEnum.VIEW_MEDICAL_INFOS)" variant="ghost"
                                        size="icon" class="h-8 w-8" @click="openView(row)" title="Voir">
                                        <Eye class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button v-if="auth.can(PermissionEnum.UPDATE_MEDICAL_INFOS)" variant="ghost"
                                        size="icon" class="h-8 w-8" @click="openEdit(row)" title="Modifier">
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button v-if="auth.can(PermissionEnum.DELETE_MEDICAL_INFOS)" variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
                                        @click="openDelete(row)" title="Supprimer">
                                        <Trash class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>

                        <TableRow v-if="medicalInfos.length === 0">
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
            @page-change="(page) => fetchMedicalInfos({ page })"
            @per-page-change="(perPage) => fetchMedicalInfos({ per_page: perPage, page: 1 })" />
    </AdminWrapper>

    <!-- Dialog unique : create / edit / view -->
    <Dialog v-model:open="medicalInfoDialogOpen">
        <DialogContent class="max-w-4xl w-full h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{ medicalInfoDialogMode === 'create'
                        ? 'Nouvelle information médicale'
                        : medicalInfoDialogMode === 'edit'
                            ? 'Modifier l\'information médicale'
                            : 'Details de l\'information médicale'
                    }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    {{ medicalInfoDialogMode === 'view'
                        ? 'Consultez les informations de l\'information médicale.'
                        : 'Renseignez les informations de l\'information médicale.' }}
                </DialogDescription>
            </DialogHeader>

            <template v-if="medicalInfoDialogMode === 'view'">
                <div class="space-y-4">
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Shield class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Libellé</p>
                            <p class="text-sm font-semibold">{{ selectedMedicalInfo?.label || '—' }}</p>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Group class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Groupe / Catégorie</p>
                            <p class="text-sm font-semibold">{{ selectedMedicalInfo?.group || '—' }}</p>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Hash class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Code</p>
                            <p class="text-sm font-semibold">{{ selectedMedicalInfo?.code || '—' }}</p>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Hash class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Type</p>
                            <p class="text-sm font-semibold">
                                {{ selectedMedicalInfo ? TYPE_LABELS[selectedMedicalInfo.type] : '—' }}
                            </p>
                        </div>
                    </div>

                    <div v-if="selectedMedicalInfo && typeRequiresOptions(selectedMedicalInfo.type)"
                        class="rounded-xl border bg-card p-4">
                        <p class="text-xs text-muted-foreground mb-2">Options disponibles</p>
                        <div v-if="!selectedMedicalInfo.options?.length" class="text-sm text-muted-foreground">
                            Aucune option définie.
                        </div>
                        <div v-else class="flex flex-wrap gap-2">
                            <span v-for="(option, i) in selectedMedicalInfo.options" :key="i"
                                class="px-2.5 py-1 rounded-full bg-muted text-xs font-medium">
                                {{ option }}
                            </span>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <ToggleRight class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Statut</p>
                            <p class="text-sm font-semibold"
                                :class="selectedMedicalInfo?.is_active ? 'text-emerald-500' : 'text-destructive'">
                                {{ selectedMedicalInfo?.is_active ? 'Actif' : 'Inactif' }}
                            </p>
                        </div>
                    </div>
                </div>
            </template>

            <template v-else>
                <div class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <Field class="md:col-span-2">
                            <FieldLabel>Nom
                                <span class="text-destructive text-xs">*</span>
                            </FieldLabel>
                            <Input v-model="form.label" placeholder="Ex: Groupe sanguin, Allergie connue..." />
                            <FieldError v-if="formErrors.label">{{ formErrors.label }}</FieldError>
                            <FieldError v-else-if="validationErrors?.label?.[0]">{{ validationErrors.label[0] }}
                            </FieldError>
                        </Field>

                        <Field class="md:col-span-2">
                            <div class="flex items-center justify-between">
                                <FieldLabel>Code</FieldLabel>
                                <button v-if="codeManuallyEdited" type="button"
                                    class="text-xs text-muted-foreground hover:text-foreground underline underline-offset-2"
                                    @click="regenerateCodeFromLabel">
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
                            <FieldLabel>Type de champ
                                <span class="text-destructive text-xs">*</span>
                            </FieldLabel>
                            <Select v-model="form.type">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="opt in TYPE_OPTIONS" :key="opt.value" :value="opt.value">
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <FieldError v-if="formErrors.type">{{ formErrors.type }}</FieldError>
                            <FieldError v-else-if="validationErrors?.type?.[0]">{{ validationErrors.type[0] }}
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
                            <FieldLabel>Groupe / Catégorie</FieldLabel>
                            <Input v-model="form.group" placeholder="Ex: Antécédents personnels médicaux" />
                        </Field>
                    </div>

                    <!-- Éditeur d'options, uniquement pour select / multi_select -->
                    <div v-if="showOptionsEditor" class="space-y-3">
                        <FieldLabel class="mb-0">
                            Options
                            <span class="text-destructive text-xs">*</span>
                            <span class="text-xs font-normal text-muted-foreground ml-1">(minimum 2)</span>
                        </FieldLabel>

                        <div class="flex gap-2">
                            <Input v-model="newOptionInput" placeholder="Nouvelle option..."
                                @keydown="onOptionInputKeydown" class="flex-1" />
                            <Button type="button" variant="outline" class="gap-1.5 shrink-0" @click="addOption">
                                <Plus class="w-3.5 h-3.5" />
                                Ajouter
                            </Button>
                        </div>

                        <div v-if="form.options.length === 0"
                            class="text-sm text-muted-foreground border border-dashed rounded-xl p-4 text-center">
                            Aucune option ajoutée. Tapez une valeur puis appuyez sur Entrée ou cliquez sur "Ajouter".
                        </div>

                        <div v-else class="flex flex-wrap gap-2">
                            <span v-for="(option, index) in form.options" :key="index"
                                class="inline-flex items-center gap-1.5 pl-3 pr-1.5 py-1 rounded-full bg-muted text-sm">
                                {{ option }}
                                <button type="button"
                                    class="w-4 h-4 rounded-full hover:bg-destructive/10 hover:text-destructive flex items-center justify-center transition-colors"
                                    @click="removeOption(index)" title="Retirer">
                                    <X class="w-3 h-3" />
                                </button>
                            </span>
                        </div>

                        <FieldError v-if="formErrors.options">{{ formErrors.options }}</FieldError>
                        <FieldError v-else-if="validationErrors?.options?.[0]">{{ validationErrors.options[0] }}
                        </FieldError>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <Button variant="outline" type="button" class="gap-2" @click="closeMedicalInfoDialog">
                            <ChevronLeft class="w-4 h-4" />
                            Retour
                        </Button>

                        <Button class="gap-2" :disabled="submitting" @click="submitForm">
                            <template v-if="submitting">
                                <Spinner class="w-4 h-4 text-white" />
                                {{ medicalInfoDialogMode === 'create' ? 'Création en cours...' : 'Envoi en cours...' }}
                            </template>
                            <template v-else>
                                <Save class="w-4 h-4" />
                                {{ medicalInfoDialogMode === 'create'
                                    ? 'Créer l\'information médicale'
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
                <DialogTitle class="text-base">Supprimer cette prestation ?</DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de supprimer
                    <span class="font-semibold text-foreground">{{ medicalInfoToDelete?.label }}</span>.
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
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{ medicalInfoToToggle?.is_active ? 'Désactiver cette prestation ?' : 'Activer cette prestation ?'
                    }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Confirmez la mise à jour du statut pour
                    <span class="font-semibold text-foreground">{{ medicalInfoToToggle?.label }}</span>.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 mt-2">
                <Button variant="outline" class="flex-1" @click="statusDialogOpen = false">Annuler</Button>
                <Button class="flex-1 gap-2" @click="confirmToggleStatus" :disabled="togglingStatus">
                    <span v-if="togglingStatus">Traitement...</span>
                    <span v-else>{{ medicalInfoToToggle?.is_active ? 'Désactiver' : 'Activer' }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>