<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminServerPagination, AdminWrapper, AdminListToolbar } from '../components'
import { Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { LaboratoryService } from '@/services'
import type { LaboratorySpecimenRecord, PaginationMeta } from '@/types'
import { toast } from 'vue-sonner'
import { Pencil, Plus, Droplets, CheckCircle, Clock } from 'lucide-vue-next'

const search = ref('')
const specimens = ref<LaboratorySpecimenRecord[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(false)

const specimenDialogOpen = ref(false)
const specimenMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedSpecimen = ref<any>(null)
const submitting = ref(false)

const form = ref({
    visit_id: '',
    order_item_id: '',
    type: 'Sang',
    collection_date: new Date().toISOString().split('T')[0],
    collected_by: '',
    notes: '',
})

const formErrors = ref<Record<string, string>>({})

async function fetchSpecimens(page = 1) {
    loading.value = true
    try {
        const response = await LaboratoryService.getSpecimens({ page, per_page: meta.value.per_page, search: search.value })
        specimens.value = response.data || []
        meta.value = response.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0 }
    } catch {
        toast.error('Erreur lors du chargement.')
    } finally {
        loading.value = false
    }
}

function submitSearch() {
    fetchSpecimens(1)
}

function onSearchInput(value: string) {
    search.value = value
    if (value.trim() === '') fetchSpecimens(1)
}

function openAdd() {
    selectedSpecimen.value = null
    specimenMode.value = 'create'
    form.value = {
        visit_id: '',
        order_item_id: '',
        type: 'Sang',
        collection_date: new Date().toISOString().split('T')[0],
        collected_by: '',
        notes: '',
    }
    formErrors.value = {}
    specimenDialogOpen.value = true
}

function openEdit(specimen: any) {
    selectedSpecimen.value = specimen
    specimenMode.value = 'edit'
    form.value = { ...specimen }
    formErrors.value = {}
    specimenDialogOpen.value = true
}

function openView(specimen: any) {
    selectedSpecimen.value = specimen
    specimenMode.value = 'view'
    specimenDialogOpen.value = true
}

function closeSpecimenDialog() {
    specimenDialogOpen.value = false
    specimenMode.value = null
    selectedSpecimen.value = null
    submitting.value = false
}

async function submitForm() {
    if (submitting.value) return
    submitting.value = true
    try {
        // À connecter avec le vrai service
        toast.success(specimenMode.value === 'create' ? 'Prélèvement créé.' : 'Prélèvement mis à jour.')
        await fetchSpecimens()
        closeSpecimenDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

const specimenTypes = ['Sang', 'Urine', 'Salive', 'Selles', 'Autre']
const statuses = {
    pending: { label: 'En attente', color: 'bg-yellow-100 text-yellow-700', icon: Clock },
    collected: { label: 'Collecté', color: 'bg-blue-100 text-blue-700', icon: Droplets },
    processed: { label: 'Traité', color: 'bg-green-100 text-green-700', icon: CheckCircle },
}

onMounted(fetchSpecimens)
</script>

<template>
    <AdminWrapper title="Laboratoire - Prélèvements">
        <template #actions>
            <AdminListToolbar
                :search="search"
                placeholder="Référence, type..."
                action-label="Nouveau prélèvement"
                @update:search="onSearchInput"
                @search="submitSearch"
                @action="openAdd"
            />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <Droplets class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ meta.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead>Référence</TableHead>
                        <TableHead>Passage</TableHead>
                        <TableHead>Type</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Date collecte</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in 5" :key="i" class="animate-pulse border-b">
                            <TableCell v-for="col in 6" :key="col">
                                <div class="h-4 bg-muted rounded-full" :style="{ width: Math.random() * 40 + 40 + '%' }" />
                            </TableCell>
                        </TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="specimen in specimens" :key="specimen.id" class="group border-b hover:bg-muted/10">
                            <TableCell class="font-medium">{{ specimen.reference }}</TableCell>
                            <TableCell><code class="text-xs bg-muted px-2 py-1 rounded">{{ specimen.visit_id }}</code></TableCell>
                            <TableCell>{{ specimen.type || '—' }}</TableCell>
                            <TableCell>
                                <span v-if="specimen.status" class="text-xs px-2 py-1 rounded" :class="statuses[specimen.status as keyof typeof statuses]?.color || 'bg-gray-100'">
                                    {{ statuses[specimen.status as keyof typeof statuses]?.label || specimen.status }}
                                </span>
                            </TableCell>
                            <TableCell class="text-xs text-muted-foreground">{{ specimen.collection_date ? new Date(specimen.collection_date).toLocaleDateString('fr') : '—' }}</TableCell>
                            <TableCell class="space-x-2">
                                <Button size="sm" variant="outline" @click="openView(specimen)">Voir</Button>
                                <Button size="sm" variant="outline" @click="openEdit(specimen)"><Pencil class="w-4 h-4" /></Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="specimens.length === 0">
                            <TableCell colspan="6" class="text-center text-muted-foreground py-8">Aucun prélèvement trouvé.</TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="meta" @change="fetchSpecimens" />

        <Dialog v-model:open="specimenDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ specimenMode === 'create' ? 'Nouveau prélèvement' : specimenMode === 'edit' ? 'Modifier le prélèvement' : 'Détails du prélèvement' }}</DialogTitle>
                </DialogHeader>
                <div v-if="specimenMode !== 'view'" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <Field>
                            <FieldLabel>Passage</FieldLabel>
                            <Input v-model="form.visit_id" type="number" placeholder="ID du passage" />
                        </Field>
                        <Field>
                            <FieldLabel>Type</FieldLabel>
                            <Select v-model="form.type">
                                <SelectTrigger>
                                    <SelectValue placeholder="Sélectionner..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="type in specimenTypes" :key="type" :value="type">{{ type }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <Field>
                            <FieldLabel>Date de collecte</FieldLabel>
                            <Input v-model="form.collection_date" type="date" />
                        </Field>
                        <Field>
                            <FieldLabel>Collecté par</FieldLabel>
                            <Input v-model="form.collected_by" placeholder="Nom du collecteur" />
                        </Field>
                    </div>
                    <Field>
                        <FieldLabel>Notes</FieldLabel>
                        <Input v-model="form.notes" placeholder="Notes supplémentaires..." />
                    </Field>
                </div>
                <div v-else class="space-y-2">
                    <div>
                        <p class="text-xs text-muted-foreground">Référence</p>
                        <p class="font-semibold">{{ selectedSpecimen?.reference }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Type</p>
                        <p>{{ selectedSpecimen?.type }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Date de collecte</p>
                        <p>{{ selectedSpecimen?.collection_date ? new Date(selectedSpecimen.collection_date).toLocaleDateString('fr') : '—' }}</p>
                    </div>
                </div>
                <DialogFooter v-if="specimenMode !== 'view'">
                    <Button variant="outline" @click="closeSpecimenDialog">Annuler</Button>
                    <Button :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
