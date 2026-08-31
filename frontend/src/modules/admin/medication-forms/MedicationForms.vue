<script setup lang="ts">
import { onMounted, ref } from 'vue'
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
    GlassWater,
    Pencil,
    Save,
    Search,
    Trash,
} from 'lucide-vue-next'
import { useMedicationForms } from '@/composables'
import {
    type MedicationForms as MedicationRecord,
    type MedicationFormDto,
    PermissionEnum,
} from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'

const auth = useAuthStore()

const {
    medicationForms,
    loading,
    fetchMedicationForms,
    createMedicationForm,
    updateMedicationForm,
    deleteMedicationForm,
    validationErrors,
    meta,
    stats,
    query,
} = useMedicationForms()

// ------- Table state -------
const tableSearch = ref('')

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const medicationFormToDelete = ref<MedicationRecord | null>(null)
const deleting = ref(false)

// ------- Create / Edit / View dialog -------
const medicationFormDialogOpen = ref(false)
const medicationFormDialogMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedMedicationForm = ref<MedicationRecord | null>(null)
const submitting = ref(false)

const defaultFormState = (): MedicationFormDto => ({
    name: '',
})

const form = ref<MedicationFormDto>(defaultFormState())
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

    fetchMedicationForms({
        search: normalizedSearch,
        page: 1,
    })
}

function onSearchInput(value: string) {
    tableSearch.value = value

    if (value.trim() !== '') return

    fetchMedicationForms({
        search: '',
        page: 1,
    })
}

function openAdd() {
    selectedMedicationForm.value = null
    medicationFormDialogMode.value = 'create'
    resetForm()
    medicationFormDialogOpen.value = true
}

function openView(medication: MedicationRecord) {
    selectedMedicationForm.value = medication
    medicationFormDialogMode.value = 'view'
    medicationFormDialogOpen.value = true
}

function openEdit(medication: MedicationRecord) {
    selectedMedicationForm.value = medication
    medicationFormDialogMode.value = 'edit'
    populateForm(medication)
    medicationFormDialogOpen.value = true
}

function closeMedicationFormDialog() {
    medicationFormDialogOpen.value = false
    medicationFormDialogMode.value = null
    selectedMedicationForm.value = null
    submitting.value = false
    resetForm()
}

function openDelete(medication: MedicationRecord) {
    medicationFormToDelete.value = medication
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    if (!medicationFormToDelete.value) return

    deleting.value = true

    try {
        await deleteMedicationForm(medicationFormToDelete.value.id)
        toast.success('Forme de médicament supprimée.')
        deleteDialogOpen.value = false
        medicationFormToDelete.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deleting.value = false
    }
}

async function submitForm() {
    if (submitting.value) return
    if (!validateForm()) return

    const payload: MedicationFormDto = {
        name: form.value.name.trim(),
    }

    submitting.value = true

    try {
        if (medicationFormDialogMode.value === 'create') {
            await createMedicationForm(payload)
            toast.success('Forme de médicament créée avec succès.')
        } else if (
            medicationFormDialogMode.value === 'edit' &&
            selectedMedicationForm.value
        ) {
            await updateMedicationForm(selectedMedicationForm.value.id, payload)
            toast.success('Forme de médicament mise à jour avec succès.')
        }

        await fetchMedicationForms()
        closeMedicationFormDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    tableSearch.value = query.value.search ?? ''
    await fetchMedicationForms()
})
</script>

<template>
    <AdminWrapper title="Formes de médicaments">
        <template #actions>
            <AdminListToolbar
                :search="tableSearch"
                placeholder="Nom..."
                action-label="Ajouter une forme"
                :permission="PermissionEnum.CREATE_MEDICATION_FORMS"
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
                    <GlassWater class="w-4 h-4 text-slate-500" />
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
                            Forme de médicament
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
                            v-for="row in medicationForms"
                            :key="row.id"
                            class="group border-b border-border/50 hover:bg-muted/10 transition-colors"
                        >
                            <TableCell>
                                <p class="text-sm font-semibold">{{ row.name }}</p>
                            </TableCell>

                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button
                                        v-if="auth.can(PermissionEnum.VIEW_MEDICATION_FORMS)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openView(row)"
                                        title="Voir"
                                    >
                                        <Eye class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.UPDATE_MEDICATION_FORMS)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openEdit(row)"
                                        title="Modifier"
                                    >
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.DELETE_MEDICATION_FORMS)"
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

                        <TableRow v-if="medicationForms.length === 0">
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
            @page-change="(page) => fetchMedicationForms({ page })"
            @per-page-change="
                (perPage) => fetchMedicationForms({ per_page: perPage, page: 1 })
            "
        />
    </AdminWrapper>

    <!-- Dialog unique : create / edit / view -->
    <Dialog v-model:open="medicationFormDialogOpen">
        <DialogContent class="max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{
                        medicationFormDialogMode === 'create'
                            ? 'Nouvelle forme de médicament'
                            : medicationFormDialogMode === 'edit'
                              ? 'Modifier la forme de médicament'
                              : 'Détails de la forme de médicament'
                    }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    {{
                        medicationFormDialogMode === 'view'
                            ? 'Consultez les informations de la forme de médicament.'
                            : 'Renseignez les informations de la forme de médicament.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <template v-if="medicationFormDialogMode === 'view'">
                <div class="space-y-4">
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <GlassWater class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Nom</p>
                            <p class="text-sm font-semibold">
                                {{ selectedMedicationForm?.name || '—' }}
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
                            <Input
                                v-model="form.name"
                                placeholder="Nom de la catégorie de médicament"
                            />
                            <FieldError v-if="formErrors.name">{{ formErrors.name }}</FieldError>
                            <FieldError v-else-if="validationErrors?.name?.[0]"
                                >{{ validationErrors.name[0] }}
                            </FieldError>
                        </Field>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <Button
                            variant="outline"
                            type="button"
                            class="gap-2"
                            @click="closeMedicationFormDialog"
                        >
                            <ChevronLeft class="w-4 h-4" />
                            Retour
                        </Button>

                        <Button class="gap-2" :disabled="submitting" @click="submitForm">
                            <template v-if="submitting">
                                <Spinner class="w-4 h-4 text-white" />
                                {{
                                    medicationFormDialogMode === 'create'
                                        ? 'Création en cours...'
                                        : 'Envoi en cours...'
                                }}
                            </template>
                            <template v-else>
                                <Save class="w-4 h-4" />
                                {{
                                    medicationFormDialogMode === 'create'
                                        ? 'Créer la forme de médicament'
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
                    >Supprimer cette forme de médicament ?</DialogTitle
                >
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de supprimer
                    <span class="font-semibold text-foreground">{{
                        medicationFormToDelete?.name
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
