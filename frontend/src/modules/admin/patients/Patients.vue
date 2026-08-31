<!-- views/admin/patients/PatientList.vue -->
<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import {
    Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { Users, UserPlus, UserMinus, Eye, Pencil, Search, Trash } from 'lucide-vue-next'
import { usePatients } from '@/composables'
import { type Patients as PatientRecord, PermissionEnum } from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'

const auth = useAuthStore()
const router = useRouter()

const { patients, loading, fetchPatients, deletePatient, meta, stats, query } = usePatients()

const tableSearch = ref('')
const deleteDialogOpen = ref(false)
const patientToDelete = ref<PatientRecord | null>(null)
const deleting = ref(false)

function formatAgeFromBirthDate(birthDate: string | Date): string {
    const today = new Date()
    const birth = new Date(birthDate)

    if (Number.isNaN(birth.getTime()) || birth > today) {
        return 'Âge inconnu'
    }

    let years = today.getFullYear() - birth.getFullYear()
    let months = today.getMonth() - birth.getMonth()

    if (today.getDate() < birth.getDate()) {
        months -= 1
    }

    if (months < 0) {
        years -= 1
        months += 12
    }

    if (years < 0) {
        return 'Âge inconnu'
    }

    if (years === 0) {
        return `${months} mois`
    }

    return `${years} ans et ${months} mois`
}

function submitSearch() {
    fetchPatients({ search: tableSearch.value.trim(), page: 1 })
}

function onSearchInput(value: string) {
    tableSearch.value = value
    if (value.trim() === '') fetchPatients({ search: '', page: 1 })
}

function openAdd() {
    router.push({ name: 'admin.patients.create' })
}

function openView(patient: PatientRecord) {
    router.push({ name: 'admin.patients.view', params: { id: patient.id } })
}

function openEdit(patient: PatientRecord) {
    router.push({ name: 'admin.patients.edit', params: { id: patient.id } })
}

function openDelete(patient: PatientRecord) {
    patientToDelete.value = patient
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    if (!patientToDelete.value) return

    deleting.value = true

    try {
        await deletePatient(patientToDelete.value.id)
        toast.success('Patient supprimé avec succès.')
        deleteDialogOpen.value = false
        patientToDelete.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deleting.value = false
    }
}

function computeAge(patient: PatientRecord): string {
    if (!patient.uncertain_birth_date && patient.birth_date) {
        return formatAgeFromBirthDate(patient.birth_date)
    }

    if (patient.estimated_age !== null
        && patient.estimated_age !== undefined) return `${patient.estimated_age} ans`

    return '—'
}

onMounted(async () => {
    tableSearch.value = query.value.search ?? ''
    await fetchPatients()
})
</script>

<template>
    <AdminWrapper title="Patients">
        <template #actions>
            <AdminListToolbar :search="tableSearch" placeholder="Nom, téléphone, référence..."
                action-label="Ajouter un patient" :permission="PermissionEnum.CREATE_PATIENTS" @update:search="onSearchInput" @search="submitSearch"
                @action="openAdd" />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <Users class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <UserMinus class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ stats.no_insurance }}</p>
                <p class="text-xs text-muted-foreground">Sans assurance</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <UserPlus class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ stats.has_insurance }}</p>
                <p class="text-xs text-muted-foreground">Avec assurance</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Patient
                        </TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Référence
                        </TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Âge
                        </TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Téléphone
                        </TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
                            Actions
                        </TableHead>
                    </TableRow>
                </TableHeader>

                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in 8" :key="i" class="animate-pulse border-b border-border/50">
                            <TableCell v-for="col in 5" :key="col">
                                <div class="h-4 bg-muted rounded-full"
                                    :style="{ width: Math.random() * 40 + 40 + '%' }" />
                            </TableCell>
                        </TableRow>
                    </template>

                    <template v-else>
                        <TableRow v-for="row in patients" :key="row.id"
                            class="group border-b border-border/50 hover:bg-muted/10 transition-colors">
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-8 h-8 rounded-lg bg-primary/10 dark:bg-primary/90 flex items-center justify-center">
                                        <span class="text-xs font-bold text-primary dark:text-white">{{ row.initials
                                            }}</span>
                                    </div>
                                    <p class="text-sm font-semibold">{{ row.full_name }}</p>
                                </div>
                            </TableCell>

                            <TableCell>
                                <code
                                    class="text-xs bg-muted px-2 py-0.5 rounded font-mono text-muted-foreground">{{ row.reference }}</code>
                            </TableCell>

                            <TableCell>
                                <span class="text-sm text-muted-foreground">{{ computeAge(row) }}</span>
                            </TableCell>

                            <TableCell>
                                <p class="text-sm text-muted-foreground">{{ row.phone ?? '—' }}</p>
                            </TableCell>

                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button v-if="auth.can(PermissionEnum.VIEW_PATIENTS)" variant="ghost" size="icon"
                                        class="h-8 w-8" @click="openView(row)" title="Voir">
                                        <Eye class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button v-if="auth.can(PermissionEnum.UPDATE_PATIENTS)" variant="ghost" size="icon"
                                        class="h-8 w-8" @click="openEdit(row)" title="Modifier">
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>

                                    <Button v-if="auth.can(PermissionEnum.DELETE_PATIENTS)" variant="ghost" size="icon"
                                        class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
                                        @click="openDelete(row)" title="Supprimer">
                                        <Trash class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>

                        <TableRow v-if="patients.length === 0">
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
            @page-change="(page) => fetchPatients({ page })"
            @per-page-change="(perPage) => fetchPatients({ per_page: perPage, page: 1 })" />
    </AdminWrapper>

    <Dialog v-model:open="deleteDialogOpen">
        <DialogContent class="max-w-sm">
            <DialogHeader>
                <DialogTitle class="text-base">Supprimer ce patient ?</DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de supprimer le patient
                    <span class="font-semibold text-foreground">{{ patientToDelete?.full_name }}</span>.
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
</template>