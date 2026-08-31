<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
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
    CustomSelect,
    Popover,
    PopoverTrigger,
    Spinner,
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
    ChevronsUpDown,
    Eye,
    Pencil,
    Pill,
    PillBottle,
    Save,
    Search,
    Trash,
} from 'lucide-vue-next'
import { useMedicationCategories } from '@/composables'
import {
    type MedicationCategories as MedicationRecord,
    type MedicationCategoryDto,
    PermissionEnum,
} from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'

const auth = useAuthStore()

const {
    medicationCategories,
    totalMedicationCategories,
    loading,
    fetchTotalMedicationCategories,
    fetchMedicationCategories,
    createMedicationCategory,
    updateMedicationCategory,
    deleteMedicationCategory,
    validationErrors,
    meta,
    stats,
    query,
} = useMedicationCategories()

const medicationCategoryOptions = computed(() =>
    totalMedicationCategories.value.map(category => ({
        value: category.id,
        label: category.name,
    }))
)

const selectedParentCategoryLabel = computed(() =>
    medicationCategoryOptions.value.find(option => option.value === form.value.parent_id)?.label
        ?? 'Non précisée'
)

// ------- Table state -------
const tableSearch = ref('')

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const medicationCategoryToDelete = ref<MedicationRecord | null>(null)
const deleting = ref(false)

// ------- Create / Edit / View dialog -------
const medicationCategoryDialogOpen = ref(false)
const medicationCategoryDialogMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedMedicationCategory = ref<MedicationRecord | null>(null)
const submitting = ref(false)

const defaultFormState = (): MedicationCategoryDto => ({
    name: '',
})

const form = ref<MedicationCategoryDto>(defaultFormState())
const formErrors = ref<Record<string, string>>({})

function resetForm() {
    form.value = defaultFormState()
    formErrors.value = {}
}

function populateForm(medication: MedicationRecord) {
    form.value = {
        name: medication.name ?? '',
    }
    formErrors.value = {}
}

function validateForm() {
    formErrors.value = {}

    if (!form.value.name.trim()) {
        formErrors.value.name = 'Le nom est obligatoire.'
    } else if (form.value.name.trim().length > 255) {
        formErrors.value.name = 'Le nom ne doit pas dépasser 255 caractères.'
    }

    return Object.keys(formErrors.value).length === 0
}

function submitSearch() {
    const normalizedSearch = tableSearch.value.trim()

    fetchMedicationCategories({
        search: normalizedSearch,
        page: 1,
    })
}

function onSearchInput(value: string) {
    tableSearch.value = value

    if (value.trim() !== '') return

    fetchMedicationCategories({
        search: '',
        page: 1,
    })
}

function openAdd() {
    selectedMedicationCategory.value = null
    medicationCategoryDialogMode.value = 'create'
    resetForm()
    medicationCategoryDialogOpen.value = true
}

function openView(medication: MedicationRecord) {
    selectedMedicationCategory.value = medication
    medicationCategoryDialogMode.value = 'view'
    medicationCategoryDialogOpen.value = true
}

function openEdit(medication: MedicationRecord) {
    selectedMedicationCategory.value = medication
    medicationCategoryDialogMode.value = 'edit'
    populateForm(medication)
    medicationCategoryDialogOpen.value = true
}

function closeMedicationCategoryDialog() {
    medicationCategoryDialogOpen.value = false
    medicationCategoryDialogMode.value = null
    selectedMedicationCategory.value = null
    submitting.value = false
    resetForm()
}

function openDelete(medication: MedicationRecord) {
    medicationCategoryToDelete.value = medication
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    if (!medicationCategoryToDelete.value) return

    deleting.value = true

    try {
        await deleteMedicationCategory(medicationCategoryToDelete.value.id)
        toast.success('Classe de médicament supprimée.')
        deleteDialogOpen.value = false
        medicationCategoryToDelete.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deleting.value = false
    }
}

async function submitForm() {
    if (submitting.value) return
    if (!validateForm()) return

    const payload: MedicationCategoryDto = {
        name: form.value.name.trim(),
    }

    submitting.value = true

    try {
        if (medicationCategoryDialogMode.value === 'create') {
            await createMedicationCategory(payload)
            toast.success('Classe de médicament créée avec succès.')
        } else if (
            medicationCategoryDialogMode.value === 'edit' &&
            selectedMedicationCategory.value
        ) {
            await updateMedicationCategory(selectedMedicationCategory.value.id, payload)
            toast.success('Classe de médicament mise à jour avec succès.')
        }

        await fetchMedicationCategories()
        closeMedicationCategoryDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    tableSearch.value = query.value.search ?? ''
    await fetchMedicationCategories()
    await fetchTotalMedicationCategories()
})
</script>

<template>
    <AdminWrapper title="Classes de médicaments">
        <template #actions>
            <AdminListToolbar
                :search="tableSearch"
                placeholder="Nom..."
                action-label="Ajouter une classe"
                :permission="PermissionEnum.CREATE_MEDICATION_CATEGORIES"
                @update:search="onSearchInput"
                @search="submitSearch"
                @action="openAdd"
            />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1"
                >
                    <PillBottle class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Classe de médicament
                        </TableHead>
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Classe parente
                        </TableHead>
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Actions
                        </TableHead>
                    </TableRow>
                </TableHeader>

                <TableBody>
                    <template v-if="loading">
                        <TableRow
                            v-for="i in 8"
                            :key="i"
                            class="animate-pulse border-b border-border/50"
                        >
                            <TableCell v-for="col in 6" :key="col">
                                <div
                                    class="h-4 bg-muted rounded-full"
                                    :style="{ width: Math.random() * 40 + 40 + '%' }"
                                />
                            </TableCell>
                        </TableRow>
                    </template>

                    <template v-else>
                        <TableRow
                            v-for="row in medicationCategories"
                            :key="row.id"
                            class="group border-b border-border/50 hover:bg-muted/10 transition-colors"
                        >
                            <TableCell>
                                <p class="text-sm font-semibold">{{ row.name }}</p>
                            </TableCell>

                            <TableCell>
                                <p
                                    class="text-sm font-semibold"
                                    :class="row.parent ? '' : 'italic text-muted-foreground'"
                                >
                                    {{ row.parent?.name || 'Aucune' }}
                                </p>
                            </TableCell>

                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button
                                        v-if="auth.can(PermissionEnum.VIEW_MEDICATION_CATEGORIES)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openView(row)"
                                        title="Voir"
                                    >
                                        <Eye class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.UPDATE_MEDICATION_CATEGORIES)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openEdit(row)"
                                        title="Modifier"
                                    >
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.DELETE_MEDICATION_CATEGORIES)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
                                        @click="openDelete(row)"
                                        title="Supprimer"
                                    >
                                        <Trash class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>

                        <TableRow v-if="medicationCategories.length === 0">
                            <TableCell :colspan="3" class="text-center py-4 text-muted-foreground">
                                <div class="flex flex-col items-center gap-2">
                                    <div
                                        class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center"
                                    >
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

        <AdminServerPagination
            :total="meta?.total ?? 0"
            :current-page="meta?.current_page ?? 1"
            :last-page="meta?.last_page ?? 1"
            :per-page="meta?.per_page ?? 10"
            @page-change="(page) => fetchMedicationCategories({ page })"
            @per-page-change="
                (perPage) => fetchMedicationCategories({ per_page: perPage, page: 1 })
            "
        />
    </AdminWrapper>

    <!-- Dialog unique : create / edit / view -->
    <Dialog v-model:open="medicationCategoryDialogOpen">
        <DialogContent class="max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{
                        medicationCategoryDialogMode === 'create'
                            ? 'Nouvelle classe de médicament'
                            : medicationCategoryDialogMode === 'edit'
                              ? 'Modifier la classe de médicament'
                              : 'Détails de la classe de médicament'
                    }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    {{
                        medicationCategoryDialogMode === 'view'
                            ? 'Consultez les informations de la classe de médicament.'
                            : 'Renseignez les informations de la classe de médicament.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <template v-if="medicationCategoryDialogMode === 'view'">
                <div class="space-y-4">
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <PillBottle class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Classe</p>
                            <p class="text-sm font-semibold">
                                {{ selectedMedicationCategory?.name || '—' }}
                            </p>
                        </div>
                    </div>

                    <div v-if="selectedMedicationCategory?.parent" class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <PillBottle class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Classe parente</p>
                            <p class="text-sm font-semibold">
                                {{ selectedMedicationCategory?.parent?.name }}
                            </p>
                        </div>
                    </div>

                    <div v-if="(selectedMedicationCategory?.children?.length ?? 0) > 0" class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Pill class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                                <p class="text-xs text-muted-foreground">Classes enfants
                                    <span class="font-semibold">({{ selectedMedicationCategory?.children?.length }})</span>
                                </p>
                            <ul class="list-disc pl-5 mt-1">
                                <li
                                    v-for="child in selectedMedicationCategory?.children || []"
                                    :key="child.id"
                                    class="text-sm font-semibold"
                                >
                                    {{ child.name }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </template>

            <template v-else>
                <div class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <Field class="md:col-span-2">
                            <FieldLabel
                                >Classe de médicament
                                <span class="text-destructive text-xs">*</span>
                            </FieldLabel>
                            <Input
                                v-model="form.name"
                                placeholder="Nom de la catégorie de médicament"
                            />
                            <FieldError v-if="formErrors.name">{{ formErrors.name }}</FieldError>
                            <FieldError v-else-if="validationErrors?.name?.[0]"
                                >{{ validationErrors.name[0] }}
                            </FieldError>
                        </Field>

                        <Field class="md:col-span-2">
                            <FieldLabel
                                >Classe parente
                            </FieldLabel>
                            <Popover>
                                <PopoverTrigger as-child>
                                    <Button
                                        variant="outline"
                                        type="button"
                                        class="w-full justify-between font-normal"
                                        :class="!form.parent_id && 'text-muted-foreground'"
                                        :disabled="loading"
                                    >
                                        <span class="truncate">{{ selectedParentCategoryLabel }}</span>
                                        <ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" />
                                    </Button>
                                </PopoverTrigger>
                                <CustomSelect
                                    :options="medicationCategoryOptions"
                                    :model-value="form.parent_id ?? ''"
                                    searchable
                                    search-placeholder="Rechercher une classe..."
                                    @update:model-value="(value) => (form.parent_id = value as number)"
                                />
                            </Popover>
                            <FieldError v-if="formErrors.parent_id">{{
                                formErrors.parent_id
                            }}</FieldError>
                            <FieldError v-else-if="validationErrors?.parent_id?.[0]"
                                >{{ validationErrors.parent_id[0] }}
                            </FieldError>
                        </Field>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <Button
                            variant="outline"
                            type="button"
                            class="gap-2"
                            @click="closeMedicationCategoryDialog"
                        >
                            <ChevronLeft class="w-4 h-4" />
                            Retour
                        </Button>

                        <Button class="gap-2" :disabled="submitting" @click="submitForm">
                            <template v-if="submitting">
                                <Spinner class="w-4 h-4 text-white" />
                                {{
                                    medicationCategoryDialogMode === 'create'
                                        ? 'Création en cours...'
                                        : 'Envoi en cours...'
                                }}
                            </template>
                            <template v-else>
                                <Save class="w-4 h-4" />
                                {{
                                    medicationCategoryDialogMode === 'create'
                                        ? 'Créer la catégorie de médicament'
                                        : 'Enregistrer les modifications'
                                }}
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
                <DialogTitle class="text-base"
                    >Supprimer cette catégorie de médicament ?</DialogTitle
                >
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de supprimer
                    <span class="font-semibold text-foreground">{{
                        medicationCategoryToDelete?.name
                    }}</span
                    >. Cette action est irréversible.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 mt-2">
                <Button variant="outline" class="flex-1" @click="deleteDialogOpen = false"
                    >Annuler</Button
                >
                <Button
                    variant="destructive"
                    class="flex-1 gap-2"
                    @click="confirmDelete"
                    :disabled="deleting"
                >
                    <span v-if="deleting">Suppression...</span>
                    <span v-else>Supprimer</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
