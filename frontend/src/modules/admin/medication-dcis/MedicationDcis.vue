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
    Spinner,
    CustomSelect,
    Popover,
    PopoverTrigger,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { ChevronLeft, ChevronsUpDown, Eye, Pencil, PillBottle, Save, Search, Tablets, Trash } from 'lucide-vue-next'
import { useMedicationCategories, useMedicationDcis } from '@/composables'
import {
    type MedicationDcis as MedicationRecord,
    type MedicationDciDto,
    PermissionEnum,
} from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'

const auth = useAuthStore()

const {
    medicationDcis,
    loading,
    fetchMedicationDcis,
    createMedicationDci,
    updateMedicationDci,
    deleteMedicationDci,
    validationErrors,
    meta,
    stats,
    query,
} = useMedicationDcis()

const {
    fetchTotalMedicationCategories,
    totalMedicationCategories
} = useMedicationCategories()

const medicationCategoryOptions = computed(() =>
    totalMedicationCategories.value.map(category => ({
        value: category.id,
        label: category.name,
    }))
)

const selectedMedicationCategoryLabel = computed(() =>
    medicationCategoryOptions.value.find(option => option.value === dci.value.medication_category_id)?.label
        ?? 'Non précisée'
)

// ------- Table state -------
const tableSearch = ref('')

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const medicationDciToDelete = ref<MedicationRecord | null>(null)
const deleting = ref(false)

// ------- Create / Edit / View dialog -------
const medicationDciDialogOpen = ref(false)
const medicationDciDialogMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedMedicationDci = ref<MedicationRecord | null>(null)
const submitting = ref(false)

const defaultDciState = (): MedicationDciDto => ({
    medication_category_id: 0,
    name: '',
})

const dci = ref<MedicationDciDto>(defaultDciState())
const formErrors = ref<Record<string, string>>({})

function resetForm() {
    dci.value = defaultDciState()
    formErrors.value = {}
}

function populateForm(medication: MedicationRecord) {
    dci.value = {
        medication_category_id: medication.medication_category_id ?? 0,
        name: medication.name ?? '',
    }
    formErrors.value = {}
}

function validateForm() {
    formErrors.value = {}

    if (!dci.value.name.trim()) {
        formErrors.value.name = 'Le nom est obligatoire.'
    } else if (dci.value.name.trim().length > 255) {
        formErrors.value.name = 'Le nom ne doit pas dépasser 255 caractères.'
    }

    return Object.keys(formErrors.value).length === 0
}

function submitSearch() {
    const normalizedSearch = tableSearch.value.trim()

    fetchMedicationDcis({
        search: normalizedSearch,
        page: 1,
    })
}

function onSearchInput(value: string) {
    tableSearch.value = value

    if (value.trim() !== '') return

    fetchMedicationDcis({
        search: '',
        page: 1,
    })
}

function openAdd() {
    selectedMedicationDci.value = null
    medicationDciDialogMode.value = 'create'
    resetForm()
    medicationDciDialogOpen.value = true
}

function openView(medication: MedicationRecord) {
    selectedMedicationDci.value = medication
    medicationDciDialogMode.value = 'view'
    medicationDciDialogOpen.value = true
}

function openEdit(medication: MedicationRecord) {
    selectedMedicationDci.value = medication
    medicationDciDialogMode.value = 'edit'
    populateForm(medication)
    medicationDciDialogOpen.value = true
}

function closeMedicationDciDialog() {
    medicationDciDialogOpen.value = false
    medicationDciDialogMode.value = null
    selectedMedicationDci.value = null
    submitting.value = false
    resetForm()
}

function openDelete(medication: MedicationRecord) {
    medicationDciToDelete.value = medication
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    if (!medicationDciToDelete.value) return

    deleting.value = true

    try {
        await deleteMedicationDci(medicationDciToDelete.value.id)
        toast.success('DCI de médicament supprimée.')
        deleteDialogOpen.value = false
        medicationDciToDelete.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deleting.value = false
    }
}

async function submitForm() {
    if (submitting.value) return
    if (!validateForm()) return

    const payload: MedicationDciDto = {
        name: dci.value.name.trim(),
        medication_category_id: dci.value.medication_category_id,
    }

    submitting.value = true

    try {
        if (medicationDciDialogMode.value === 'create') {
            await createMedicationDci(payload)
            toast.success('DCI de médicament créé avec succès.')
        } else if (medicationDciDialogMode.value === 'edit' && selectedMedicationDci.value) {
            await updateMedicationDci(selectedMedicationDci.value.id, payload)
            toast.success('DCI de médicament mis à jour avec succès.')
        }

        await fetchMedicationDcis()
        closeMedicationDciDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    tableSearch.value = query.value.search ?? ''
    await fetchMedicationDcis()
    await fetchTotalMedicationCategories()
})
</script>

<template>
    <AdminWrapper title="DCIs de médicaments">
        <template #actions>
            <AdminListToolbar
                :search="tableSearch"
                placeholder="Nom, classe..."
                action-label="Ajouter un DCI"
                :permission="PermissionEnum.CREATE_MEDICATION_DCIS"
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
                    <Tablets class="w-4 h-4 text-slate-500" />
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
                            DCI de médicament
                        </TableHead>
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Classe thérapeutique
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
                            v-for="row in medicationDcis"
                            :key="row.id"
                            class="group border-b border-border/50 hover:bg-muted/10 transition-colors"
                        >
                            <TableCell>
                                <p class="text-sm font-semibold">{{ row.name }}</p>
                            </TableCell>

                            <TableCell>
                                <p :class="row.category ? 'text-sm font-semibold' : 'text-sm text-muted-foreground italic'">
                                    {{ row.category?.name || 'Non assignée' }}
                                </p>
                            </TableCell>

                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button
                                        v-if="auth.can(PermissionEnum.VIEW_MEDICATION_DCIS)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openView(row)"
                                        title="Voir"
                                    >
                                        <Eye class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.UPDATE_MEDICATION_DCIS)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openEdit(row)"
                                        title="Modifier"
                                    >
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.DELETE_MEDICATION_DCIS)"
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

                        <TableRow v-if="medicationDcis.length === 0">
                            <TableCell :colspan="2" class="text-center py-4 text-muted-foreground">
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
            @page-change="(page) => fetchMedicationDcis({ page })"
            @per-page-change="(perPage) => fetchMedicationDcis({ per_page: perPage, page: 1 })"
        />
    </AdminWrapper>

    <!-- Dialog unique : create / edit / view -->
    <Dialog v-model:open="medicationDciDialogOpen">
        <DialogContent class="max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{
                        medicationDciDialogMode === 'create'
                            ? 'Nouveau DCI de médicament'
                            : medicationDciDialogMode === 'edit'
                              ? 'Modifier le DCI de médicament'
                              : 'Détails du DCI de médicament'
                    }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    {{
                        medicationDciDialogMode === 'view'
                            ? 'Consultez les informations du DCI de médicament.'
                            : 'Renseignez les informations du DCI de médicament.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <template v-if="medicationDciDialogMode === 'view'">
                <div class="space-y-4">
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Tablets class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Nom</p>
                            <p class="text-sm font-semibold">
                                {{ selectedMedicationDci?.name || '—' }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <PillBottle class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Classe thérapeutique</p>
                            <p class="text-sm font-semibold">
                                {{ selectedMedicationDci?.category?.name || '—' }}
                            </p>
                        </div>
                    </div>
                </div>
            </template>

            <template v-else>
                <div class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <Field class="md:col-span-2">
                            <FieldLabel
                                >Nom
                                <span class="text-destructive text-xs">*</span>
                            </FieldLabel>
                            <Input v-model="dci.name" placeholder="Nom du DCI de médicament" />
                            <FieldError v-if="formErrors.name">{{ formErrors.name }}</FieldError>
                            <FieldError v-else-if="validationErrors?.name?.[0]"
                                >{{ validationErrors.name[0] }}
                            </FieldError>
                        </Field>

                        <Field class="md:col-span-2">
                            <FieldLabel
                                >Catégorie de médicament
                                <span class="text-destructive text-xs">*</span>
                            </FieldLabel>
                            <Popover>
                                <PopoverTrigger as-child>
                                    <Button
                                        variant="outline"
                                        type="button"
                                        class="w-full justify-between font-normal"
                                        :class="!dci.medication_category_id && 'text-muted-foreground'"
                                        :disabled="loading"
                                    >
                                        <span class="truncate">{{ selectedMedicationCategoryLabel }}</span>
                                        <ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" />
                                    </Button>
                                </PopoverTrigger>
                                <CustomSelect
                                    :options="medicationCategoryOptions"
                                    :model-value="dci.medication_category_id"
                                    searchable
                                    search-placeholder="Rechercher une catégorie..."
                                    @update:model-value="(value) => (dci.medication_category_id = value as number)"
                                />
                            </Popover>
                            <FieldError v-if="formErrors.medication_category_id">{{
                                formErrors.medication_category_id
                            }}</FieldError>
                            <FieldError v-else-if="validationErrors?.medication_category_id?.[0]"
                                >{{ validationErrors.medication_category_id[0] }}
                            </FieldError>
                        </Field>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <Button
                            variant="outline"
                            type="button"
                            class="gap-2"
                            @click="closeMedicationDciDialog"
                        >
                            <ChevronLeft class="w-4 h-4" />
                            Retour
                        </Button>

                        <Button class="gap-2" :disabled="submitting" @click="submitForm">
                            <template v-if="submitting">
                                <Spinner class="w-4 h-4 text-white" />
                                {{
                                    medicationDciDialogMode === 'create'
                                        ? 'Création en cours...'
                                        : 'Envoi en cours...'
                                }}
                            </template>
                            <template v-else>
                                <Save class="w-4 h-4" />
                                {{
                                    medicationDciDialogMode === 'create'
                                        ? 'Créer le DCI de médicament'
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
                <DialogTitle class="text-base">Supprimer ce DCI de médicament ?</DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de supprimer
                    <span class="font-semibold text-foreground">{{
                        medicationDciToDelete?.name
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
