<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldError, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Switch, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { Pencil, Plus, Search, Trash, ToggleRight, Package } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const router = useRouter()
const search = ref('')
const medications = ref<any[]>([])
const loading = ref(false)
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

const medicationDialogOpen = ref(false)
const medicationMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedMedication = ref<any>(null)
const submitting = ref(false)

const form = ref({
    name: '',
    code: '',
    description: '',
    is_active: true,
})

const formErrors = ref<Record<string, string>>({})

async function fetchMedications(page = 1) {
    loading.value = true
    try {
        // À connecter avec le vrai service une fois implémenté
        medications.value = []
        meta.value = { current_page: 1, last_page: 1, per_page: 10, total: 0 }
    } catch {
        toast.error('Erreur lors du chargement.')
    } finally {
        loading.value = false
    }
}

function submitSearch() {
    fetchMedications(1)
}

function onSearchInput(value: string) {
    search.value = value
    if (value.trim() === '') fetchMedications(1)
}

function openAdd() {
    selectedMedication.value = null
    medicationMode.value = 'create'
    form.value = { name: '', code: '', description: '', is_active: true }
    formErrors.value = {}
    medicationDialogOpen.value = true
}

function openEdit(medication: any) {
    selectedMedication.value = medication
    medicationMode.value = 'edit'
    form.value = { ...medication }
    formErrors.value = {}
    medicationDialogOpen.value = true
}

function openView(medication: any) {
    selectedMedication.value = medication
    medicationMode.value = 'view'
    medicationDialogOpen.value = true
}

function closeMedicationDialog() {
    medicationDialogOpen.value = false
    medicationMode.value = null
    selectedMedication.value = null
    submitting.value = false
}

async function submitForm() {
    if (submitting.value) return
    submitting.value = true
    try {
        // À connecter avec le vrai service
        toast.success(medicationMode.value === 'create' ? 'Médicament créé.' : 'Médicament mis à jour.')
        await fetchMedications()
        closeMedicationDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(fetchMedications)
</script>

<template>
    <AdminWrapper title="Médicaments">
        <template #actions>
            <AdminListToolbar
                :search="search"
                placeholder="Nom, code..."
                action-label="Ajouter un médicament"
                @update:search="onSearchInput"
                @search="submitSearch"
                @action="openAdd"
            />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <Package class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ meta.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
                    <ToggleRight class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-emerald-600">{{ medications.filter(m => m.is_active).length }}</p>
                <p class="text-xs text-muted-foreground">Actifs</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead>Nom</TableHead>
                        <TableHead>Code</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in 5" :key="i" class="animate-pulse border-b">
                            <TableCell v-for="col in 4" :key="col">
                                <div class="h-4 bg-muted rounded-full" :style="{ width: Math.random() * 40 + 40 + '%' }" />
                            </TableCell>
                        </TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="medication in medications" :key="medication.id" class="group border-b hover:bg-muted/10">
                            <TableCell class="font-medium">{{ medication.name }}</TableCell>
                            <TableCell><code class="text-xs bg-muted px-2 py-1 rounded">{{ medication.code || '—' }}</code></TableCell>
                            <TableCell><span class="text-xs px-2 py-1 rounded" :class="medication.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700'">{{ medication.is_active ? 'Actif' : 'Inactif' }}</span></TableCell>
                            <TableCell class="space-x-2">
                                <Button size="sm" variant="outline" @click="openView(medication)">Voir</Button>
                                <Button size="sm" variant="outline" @click="openEdit(medication)"><Pencil class="w-4 h-4" /></Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="medications.length === 0">
                            <TableCell colspan="4" class="text-center text-muted-foreground py-8">Aucun médicament trouvé.</TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="meta" @change="fetchMedications" />

        <Dialog v-model:open="medicationDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ medicationMode === 'create' ? 'Ajouter un médicament' : medicationMode === 'edit' ? 'Modifier le médicament' : 'Détails du médicament' }}</DialogTitle>
                </DialogHeader>
                <div v-if="medicationMode !== 'view'" class="space-y-4">
                    <Field>
                        <FieldLabel>Nom</FieldLabel>
                        <Input v-model="form.name" placeholder="Nom du médicament" />
                        <FieldError v-if="formErrors.name">{{ formErrors.name }}</FieldError>
                    </Field>
                    <Field>
                        <FieldLabel>Code</FieldLabel>
                        <Input v-model="form.code" placeholder="Code pharmacope" />
                    </Field>
                    <Field>
                        <FieldLabel>Description</FieldLabel>
                        <Input v-model="form.description" placeholder="Description" />
                    </Field>
                    <Field class="flex items-center gap-2">
                        <FieldLabel>Actif</FieldLabel>
                        <Switch v-model="form.is_active" />
                    </Field>
                </div>
                <div v-else class="space-y-2">
                    <div>
                        <p class="text-xs text-muted-foreground">Nom</p>
                        <p class="font-semibold">{{ selectedMedication?.name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Code</p>
                        <p>{{ selectedMedication?.code || '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Description</p>
                        <p>{{ selectedMedication?.description || '—' }}</p>
                    </div>
                </div>
                <DialogFooter v-if="medicationMode !== 'view'">
                    <Button variant="outline" @click="closeMedicationDialog">Annuler</Button>
                    <Button :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
