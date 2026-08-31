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
    Cake,
    Calendar,
    ChevronLeft,
    Eye,
    Pencil,
    Save,
    Search,
    Text,
    Trash,
} from 'lucide-vue-next'
import { useHolidays } from '@/composables'
import { type Holidays as HolidayRecord, type HolidayDto, PermissionEnum } from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'
import { formatDate, toDateInputValue } from '@/lib/utils'

const auth = useAuthStore()

const {
    holidays,
    loading,
    fetchHolidays,
    createHoliday,
    updateHoliday,
    deleteHoliday,
    validationErrors,
    meta,
    stats,
    query,
} = useHolidays()

// ------- Table state -------
const tableSearch = ref('')

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const holidayToDelete = ref<HolidayRecord | null>(null)
const deleting = ref(false)

// ------- Create / Edit / View dialog -------
const holidayDialogOpen = ref(false)
const holidayDialogMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedHoliday = ref<HolidayRecord | null>(null)
const submitting = ref(false)

const defaultFormState = (): HolidayDto => ({
    name: '',
    date: '',
})

const form = ref<HolidayDto>(defaultFormState())
const formErrors = ref<Record<string, string>>({})

function resetForm() {
    form.value = defaultFormState()
    formErrors.value = {}
}

function populateForm(holiday: HolidayRecord) {
    form.value = {
        name: holiday.name ?? '',
        date: holiday.date ? toDateInputValue(holiday.date) : '',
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

    if (!form.value.date.trim()) {
        formErrors.value.date = 'La date est obligatoire.'
    }

    return Object.keys(formErrors.value).length === 0
}

function submitSearch() {
    const normalizedSearch = tableSearch.value.trim()

    fetchHolidays({
        search: normalizedSearch,
        page: 1,
    })
}

function onSearchInput(value: string) {
    tableSearch.value = value

    if (value.trim() !== '') return

    fetchHolidays({
        search: '',
        page: 1,
    })
}

function openAdd() {
    selectedHoliday.value = null
    holidayDialogMode.value = 'create'
    resetForm()
    holidayDialogOpen.value = true
}

function openView(holiday: HolidayRecord) {
    selectedHoliday.value = holiday
    holidayDialogMode.value = 'view'
    holidayDialogOpen.value = true
}

function openEdit(holiday: HolidayRecord) {
    selectedHoliday.value = holiday
    holidayDialogMode.value = 'edit'
    populateForm(holiday)
    holidayDialogOpen.value = true
}

function closeHolidayDialog() {
    holidayDialogOpen.value = false
    holidayDialogMode.value = null
    selectedHoliday.value = null
    submitting.value = false
    resetForm()
}

function openDelete(holiday: HolidayRecord) {
    holidayToDelete.value = holiday
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    if (!holidayToDelete.value) return

    deleting.value = true

    try {
        await deleteHoliday(holidayToDelete.value.id)
        toast.success('Jour férié supprimé avec succès.')
        deleteDialogOpen.value = false
        holidayToDelete.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deleting.value = false
    }
}

async function submitForm() {
    if (submitting.value) return
    if (!validateForm()) return

    const payload: HolidayDto = {
        name: form.value.name.trim(),
        date: form.value.date.trim() || '',
    }

    submitting.value = true

    try {
        if (holidayDialogMode.value === 'create') {
            await createHoliday(payload)
            toast.success('Jour férié créé avec succès.')
        } else if (holidayDialogMode.value === 'edit' && selectedHoliday.value) {
            await updateHoliday(selectedHoliday.value.id, payload)
            toast.success('Jour férié mis à jour avec succès.')
        }

        await fetchHolidays()
        closeHolidayDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    tableSearch.value = query.value.search ?? ''
    await fetchHolidays()
})
</script>

<template>
    <AdminWrapper title="Jours fériés">
        <template #actions>
            <AdminListToolbar
                :search="tableSearch"
                placeholder="Nom, Date..."
                action-label="Ajouter un jour férié"
                :permission="PermissionEnum.CREATE_HOLIDAYS"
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
                    <Cake class="w-4 h-4 text-slate-500" />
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
                            Jour férié
                        </TableHead>
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                        >
                            Date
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
                            v-for="row in holidays"
                            :key="row.id"
                            class="group border-b border-border/50 hover:bg-muted/10 transition-colors"
                        >
                            <TableCell>
                                <p class="text-sm font-semibold">{{ row.name }}</p>
                            </TableCell>

                            <TableCell>
                                <p class="text-sm text-muted-foreground">
                                    {{ row.date ? formatDate(row.date) : '—' }}
                                </p>
                            </TableCell>

                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button
                                        v-if="auth.can(PermissionEnum.VIEW_HOLIDAYS)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openView(row)"
                                        title="Voir"
                                    >
                                        <Eye class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.UPDATE_HOLIDAYS)"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        @click="openEdit(row)"
                                        title="Modifier"
                                    >
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button
                                        v-if="auth.can(PermissionEnum.DELETE_HOLIDAYS)"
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

                        <TableRow v-if="holidays.length === 0">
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
            @page-change="(page) => fetchHolidays({ page })"
            @per-page-change="(perPage) => fetchHolidays({ per_page: perPage, page: 1 })"
        />
    </AdminWrapper>

    <!-- Dialog unique : create / edit / view -->
    <Dialog v-model:open="holidayDialogOpen">
        <DialogContent class="sm:max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{
                        holidayDialogMode === 'create'
                            ? 'Nouveau jour férié'
                            : holidayDialogMode === 'edit'
                              ? 'Modifier le jour férié'
                              : 'Details de le jour férié'
                    }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    {{
                        holidayDialogMode === 'view'
                            ? 'Consultez les informations de le jour férié.'
                            : 'Renseignez les informations de le jour férié.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <template v-if="holidayDialogMode === 'view'">
                <div class="space-y-4">
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Text class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Nom</p>
                            <p class="text-sm font-semibold">{{ selectedHoliday?.name || '—' }}</p>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                        <Calendar class="w-4 h-4 mt-1 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Date</p>
                            <p class="text-sm font-semibold">
                                {{ selectedHoliday?.date ? formatDate(selectedHoliday.date) : '—' }}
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
                            <Input v-model="form.name" placeholder="Nom du jour férié" />
                            <FieldError v-if="formErrors.name">{{ formErrors.name }}</FieldError>
                            <FieldError v-else-if="validationErrors?.name?.[0]"
                                >{{ validationErrors.name[0] }}
                            </FieldError>
                        </Field>

                        <Field class="md:col-span-2">
                            <FieldLabel>Date</FieldLabel>
                            <Input v-model="form.date" type="date" placeholder="Date de la fête" />
                            <FieldError v-if="formErrors.date">{{ formErrors.date }}</FieldError>
                            <FieldError v-else-if="validationErrors?.date?.[0]"
                                >{{ validationErrors.date[0] }}
                            </FieldError>
                        </Field>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <Button
                            variant="outline"
                            type="button"
                            class="gap-2"
                            @click="closeHolidayDialog"
                        >
                            <ChevronLeft class="w-4 h-4" />
                            Retour
                        </Button>

                        <Button class="gap-2" :disabled="submitting" @click="submitForm">
                            <template v-if="submitting">
                                <Spinner class="w-4 h-4 text-white" />
                                {{
                                    holidayDialogMode === 'create'
                                        ? 'Création en cours...'
                                        : 'Envoi en cours...'
                                }}
                            </template>
                            <template v-else>
                                <Save class="w-4 h-4" />
                                {{
                                    holidayDialogMode === 'create'
                                        ? 'Créer le jour férié'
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
                <DialogTitle class="text-base">Supprimer ce jour férié ?</DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de supprimer
                    <span class="font-semibold text-foreground">{{ holidayToDelete?.name }}</span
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
