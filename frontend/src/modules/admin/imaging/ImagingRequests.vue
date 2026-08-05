<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper, AdminListToolbar, AdminServerPagination } from '../components'
import { Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { ImagingService } from '@/services'
import type { OrderV2Record, PaginationMeta } from '@/types'
import { formatDate } from '@/lib/utils'
import { Pencil, Plus, Camera } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const search = ref('')
const requests = ref<OrderV2Record[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(false)

const requestDialogOpen = ref(false)
const requestMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedRequest = ref<any>(null)
const submitting = ref(false)

const form = ref({
    visit_id: '',
    imagingType: 'Radiographie',
    bodyArea: '',
    clinical_indication: '',
    priority: 'normal',
})

async function fetchRequests(page = 1) {
    loading.value = true
    try {
        const response = await ImagingService.getRequests({ page, per_page: meta.value.per_page, search: search.value })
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
    form.value = { visit_id: '', imagingType: 'Radiographie', bodyArea: '', clinical_indication: '', priority: 'normal' }
    requestDialogOpen.value = true
}

function openEdit(request: any) {
    selectedRequest.value = request
    requestMode.value = 'edit'
    form.value = { ...request }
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
    submitting.value = false
}

async function submitForm() {
    if (submitting.value) return
    submitting.value = true
    try {
        toast.success('Enregistré.')
        await fetchRequests()
        closeRequestDialog()
    } catch {
        toast.error('Erreur.')
    } finally {
        submitting.value = false
    }
}

onMounted(fetchRequests)
</script>

<template>
    <AdminWrapper title="Imagerie - Demandes">
        <template #actions>
            <AdminListToolbar :search="search" placeholder="Type..." action-label="Nouvelle" @update:search="onSearchInput" @search="submitSearch" @action="openAdd" />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center mb-1"><Camera class="w-4 h-4 text-slate-500" /></div>
                <p class="text-2xl font-bold">{{ meta.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 border-b">
                        <TableHead>Référence</TableHead>
                        <TableHead>Type</TableHead>
                        <TableHead>Passage</TableHead>
                        <TableHead>Priorité</TableHead>
                        <TableHead>Date</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in 5" :key="i" class="animate-pulse border-b">
                            <TableCell v-for="col in 6" :key="col"><div class="h-4 bg-muted rounded-full" :style="{ width: Math.random() * 40 + 40 + '%' }" /></TableCell>
                        </TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="req in requests" :key="req.id" class="border-b hover:bg-muted/10">
                            <TableCell class="font-medium">{{ req.reference || `#${req.id}` }}</TableCell>
                            <TableCell>{{ req.imagingType || '—' }}</TableCell>
                            <TableCell><code class="text-xs bg-muted px-2 py-1 rounded">{{ req.visit_id }}</code></TableCell>
                            <TableCell><span class="text-xs px-2 py-1 rounded" :class="req.priority === 'urgent' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700'">{{ req.priority === 'urgent' ? 'Urgent' : 'Normal' }}</span></TableCell>
                            <TableCell class="text-xs text-muted-foreground">{{ formatDate(req.created_at, true) }}</TableCell>
                            <TableCell class="space-x-2"><Button size="sm" variant="outline" @click="openView(req)">Voir</Button><Button size="sm" variant="outline" @click="openEdit(req)"><Pencil class="w-4 h-4" /></Button></TableCell>
                        </TableRow>
                        <TableRow v-if="requests.length === 0">
                            <TableCell colspan="6" class="text-center text-muted-foreground py-8">Aucune demande trouvée.</TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="meta" @change="fetchRequests" />

        <Dialog v-model:open="requestDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ requestMode === 'create' ? 'Nouvelle demande' : requestMode === 'edit' ? 'Modifier' : 'Détails' }}</DialogTitle>
                </DialogHeader>
                <div v-if="requestMode !== 'view'" class="space-y-4">
                    <Field>
                        <FieldLabel>Passage</FieldLabel>
                        <Input v-model="form.visit_id" type="number" />
                    </Field>
                    <Field>
                        <FieldLabel>Type</FieldLabel>
                        <Select v-model="form.imagingType">
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="t in ['Radiographie', 'Échographie', 'CT', 'IRM']" :key="t" :value="t">{{ t }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                    <Field>
                        <FieldLabel>Zone</FieldLabel>
                        <Input v-model="form.bodyArea" />
                    </Field>
                    <Field>
                        <FieldLabel>Indication</FieldLabel>
                        <Input v-model="form.clinical_indication" />
                    </Field>
                </div>
                <DialogFooter v-if="requestMode !== 'view'">
                    <Button variant="outline" @click="closeRequestDialog">Annuler</Button>
                    <Button :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
