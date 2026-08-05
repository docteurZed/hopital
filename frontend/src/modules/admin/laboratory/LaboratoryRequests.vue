<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { AdminWrapper, AdminListToolbar, AdminServerPagination } from '../components'
import { Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { LaboratoryService } from '@/services'
import type { OrderV2Record } from '@/types'
import { formatDate } from '@/lib/utils'
import { Pencil, Plus, Beaker, CheckCircle, Clock } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const router = useRouter()
const search = ref('')
const requests = ref<OrderV2Record[]>([])
const loading = ref(false)
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

const requestDialogOpen = ref(false)
const requestMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedRequest = ref<any>(null)
const submitting = ref(false)

const form = ref({
    visit_id: '',
    patient_id: '',
    order_date: new Date().toISOString().split('T')[0],
    due_date: '',
    tests: [] as string[],
    notes: '',
})

const formErrors = ref<Record<string, string>>({})
const testOptions = ref<any[]>([])

async function fetchRequests(page = 1) {
    loading.value = true
    try {
        const response = await LaboratoryService.getRequests({ per_page: meta.value.per_page, page, search: search.value })
        requests.value = response.data || []
        meta.value = response.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0 }
    } catch {
        toast.error('Erreur lors du chargement.')
    } finally {
        loading.value = false
    }
}

function submitSearch() {
    fetchRequests(1)
}

function onSearchInput(value: string) {
    search.value = value
    if (value.trim() === '') fetchRequests(1)
}

function openAdd() {
    selectedRequest.value = null
    requestMode.value = 'create'
    form.value = {
        visit_id: '',
        patient_id: '',
        order_date: new Date().toISOString().split('T')[0],
        due_date: '',
        tests: [],
        notes: '',
    }
    formErrors.value = {}
    requestDialogOpen.value = true
}

function openEdit(request: any) {
    selectedRequest.value = request
    requestMode.value = 'edit'
    form.value = { ...request }
    formErrors.value = {}
    requestDialogOpen.value = true
}

function openView(request: any) {
    selectedRequest.value = request
    requestMode.value = 'view'
    requestDialogOpen.value = true
}

function closeRequestDialog() {
    requestDialogOpen.value = false
    requestMode.value = null
    selectedRequest.value = null
    submitting.value = false
}

async function submitForm() {
    if (submitting.value) return
    submitting.value = true
    try {
        // À connecter avec le vrai service
        toast.success(requestMode.value === 'create' ? 'Demande créée.' : 'Demande mise à jour.')
        await fetchRequests()
        closeRequestDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

const statuses = {
    pending: { label: 'En attente', color: 'bg-yellow-100 text-yellow-700', icon: Clock },
    completed: { label: 'Complétée', color: 'bg-green-100 text-green-700', icon: CheckCircle },
}

onMounted(fetchRequests)
</script>

<template>
    <AdminWrapper title="Laboratoire - Demandes">
        <template #actions>
            <AdminListToolbar
                :search="search"
                placeholder="Patient, test..."
                action-label="Nouvelle demande"
                @update:search="onSearchInput"
                @search="submitSearch"
                @action="openAdd"
            />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <Beaker class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ meta.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-yellow-50 dark:bg-yellow-950 flex items-center justify-center mb-1">
                    <Clock class="w-4 h-4 text-yellow-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-yellow-600">{{ requests.filter(r => r.status === 'pending').length }}</p>
                <p class="text-xs text-muted-foreground">En attente</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
                    <CheckCircle class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-emerald-600">{{ requests.filter(r => r.status === 'completed').length }}</p>
                <p class="text-xs text-muted-foreground">Complétées</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead>Référence</TableHead>
                        <TableHead>Patient</TableHead>
                        <TableHead>Passage</TableHead>
                        <TableHead>Tests</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Date</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in 5" :key="i" class="animate-pulse border-b">
                            <TableCell v-for="col in 7" :key="col">
                                <div class="h-4 bg-muted rounded-full" :style="{ width: Math.random() * 40 + 40 + '%' }" />
                            </TableCell>
                        </TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="req in requests" :key="req.id" class="group border-b hover:bg-muted/10">
                            <TableCell class="font-medium">{{ req.reference || `#${req.id}` }}</TableCell>
                            <TableCell>{{ req.patient?.name }}</TableCell>
                            <TableCell><code class="text-xs bg-muted px-2 py-1 rounded">{{ req.visit_id }}</code></TableCell>
                            <TableCell class="text-xs">{{ req.tests?.length || 0 }}</TableCell>
                            <TableCell>
                                <span v-if="req.status" class="text-xs px-2 py-1 rounded" :class="statuses[req.status as keyof typeof statuses]?.color || 'bg-gray-100'">
                                    {{ statuses[req.status as keyof typeof statuses]?.label || req.status }}
                                </span>
                            </TableCell>
                            <TableCell class="text-xs text-muted-foreground">{{ formatDate(req.created_at, true) }}</TableCell>
                            <TableCell class="space-x-2">
                                <Button size="sm" variant="outline" @click="openView(req)">Voir</Button>
                                <Button size="sm" variant="outline" @click="openEdit(req)"><Pencil class="w-4 h-4" /></Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="requests.length === 0">
                            <TableCell colspan="7" class="text-center text-muted-foreground py-8">Aucune demande trouvée.</TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="meta" @change="fetchRequests" />

        <Dialog v-model:open="requestDialogOpen">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{ requestMode === 'create' ? 'Nouvelle demande' : requestMode === 'edit' ? 'Modifier la demande' : 'Détails de la demande' }}</DialogTitle>
                </DialogHeader>
                <div v-if="requestMode !== 'view'" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <Field>
                            <FieldLabel>Passage</FieldLabel>
                            <Input v-model="form.visit_id" type="number" placeholder="ID du passage" />
                        </Field>
                        <Field>
                            <FieldLabel>Date limite</FieldLabel>
                            <Input v-model="form.due_date" type="date" />
                        </Field>
                    </div>
                    <Field>
                        <FieldLabel>Notes</FieldLabel>
                        <Input v-model="form.notes" placeholder="Instructions spéciales..." />
                    </Field>
                </div>
                <div v-else class="space-y-2">
                    <div>
                        <p class="text-xs text-muted-foreground">Passage</p>
                        <p class="font-semibold">#{{ selectedRequest?.visit_id }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Date</p>
                        <p>{{ formatDate(selectedRequest?.created_at, true) }}</p>
                    </div>
                </div>
                <DialogFooter v-if="requestMode !== 'view'">
                    <Button variant="outline" @click="closeRequestDialog">Annuler</Button>
                    <Button :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
