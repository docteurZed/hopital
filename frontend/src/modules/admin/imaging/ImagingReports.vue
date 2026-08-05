<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper, AdminListToolbar, AdminServerPagination } from '../components'
import { Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow, Textarea } from '@/components'
import { ImagingService } from '@/services'
import type { ImagingReportRecord, PaginationMeta } from '@/types'
import { toast } from 'vue-sonner'
import { Pencil, Plus, FileText, CheckCircle } from 'lucide-vue-next'

const search = ref('')
const reports = ref<ImagingReportRecord[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(false)

const reportDialogOpen = ref(false)
const reportMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedReport = ref<any>(null)
const submitting = ref(false)

const form = ref({
    order_item_id: '',
    report: '',
    findings: '',
})

async function fetchReports(page = 1) {
    loading.value = true
    try {
        const response = await ImagingService.getReports({ page, per_page: meta.value.per_page, search: search.value })
        reports.value = response.data || []
        meta.value = response.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0 }
    } catch {
        toast.error('Erreur.')
    } finally {
        loading.value = false
    }
}

function submitSearch() { fetchReports(1) }
function onSearchInput(value: string) {
    search.value = value
    if (value.trim() === '') fetchReports(1)
}

function openAdd() {
    selectedReport.value = null
    reportMode.value = 'create'
    form.value = { order_item_id: '', report: '', findings: '' }
    reportDialogOpen.value = true
}

function openEdit(report: any) {
    selectedReport.value = report
    reportMode.value = 'edit'
    form.value = { ...report }
    reportDialogOpen.value = true
}

function openView(report: any) {
    selectedReport.value = report
    reportMode.value = 'view'
    reportDialogOpen.value = true
}

function closeReportDialog() {
    reportDialogOpen.value = false
    reportMode.value = null
    submitting.value = false
}

async function submitForm() {
    if (submitting.value) return
    submitting.value = true
    try {
        toast.success(reportMode.value === 'create' ? 'Créé.' : 'Mis à jour.')
        await fetchReports()
        closeReportDialog()
    } catch {
        toast.error('Erreur.')
    } finally {
        submitting.value = false
    }
}

onMounted(fetchReports)
</script>

<template>
    <AdminWrapper title="Imagerie - Rapports">
        <template #actions>
            <AdminListToolbar :search="search" placeholder="Rapport..." action-label="Nouveau" @update:search="onSearchInput" @search="submitSearch" @action="openAdd" />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center mb-1"><FileText class="w-4 h-4 text-slate-500" /></div>
                <p class="text-2xl font-bold">{{ meta.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 border-b">
                        <TableHead>ID</TableHead>
                        <TableHead>Order Item</TableHead>
                        <TableHead>Rapport</TableHead>
                        <TableHead>Validé</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in 5" :key="i" class="animate-pulse border-b">
                            <TableCell v-for="col in 5" :key="col"><div class="h-4 bg-muted rounded-full" :style="{ width: Math.random() * 40 + 40 + '%' }" /></TableCell>
                        </TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="report in reports" :key="report.id" class="border-b hover:bg-muted/10">
                            <TableCell class="font-medium">#{{ report.id }}</TableCell>
                            <TableCell><code class="text-xs bg-muted px-2 py-1 rounded">{{ report.order_item_id }}</code></TableCell>
                            <TableCell class="text-sm max-w-sm truncate">{{ report.report || '—' }}</TableCell>
                            <TableCell><span v-if="report.validated_at" class="text-xs px-2 py-1 rounded bg-green-100 text-green-700 flex items-center gap-1"><CheckCircle class="w-3 h-3" /> Validé</span></TableCell>
                            <TableCell class="space-x-2"><Button size="sm" variant="outline" @click="openView(report)">Voir</Button><Button size="sm" variant="outline" @click="openEdit(report)"><Pencil class="w-4 h-4" /></Button></TableCell>
                        </TableRow>
                        <TableRow v-if="reports.length === 0">
                            <TableCell colspan="5" class="text-center text-muted-foreground py-8">Aucun rapport trouvé.</TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="meta" @change="fetchReports" />

        <Dialog v-model:open="reportDialogOpen">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{ reportMode === 'create' ? 'Nouveau rapport' : reportMode === 'edit' ? 'Modifier' : 'Détails' }}</DialogTitle>
                </DialogHeader>
                <div v-if="reportMode !== 'view'" class="space-y-4">
                    <Field>
                        <FieldLabel>Order Item</FieldLabel>
                        <Input v-model="form.order_item_id" type="number" />
                    </Field>
                    <Field>
                        <FieldLabel>Rapport</FieldLabel>
                        <Textarea v-model="form.report" placeholder="Rapport d'imagerie..." />
                    </Field>
                    <Field>
                        <FieldLabel>Constatations</FieldLabel>
                        <Textarea v-model="form.findings" placeholder="Constatations détaillées..." />
                    </Field>
                </div>
                <div v-else class="space-y-2">
                    <div>
                        <p class="text-xs text-muted-foreground">Rapport</p>
                        <p class="whitespace-pre-wrap text-sm">{{ selectedReport?.report }}</p>
                    </div>
                </div>
                <DialogFooter v-if="reportMode !== 'view'">
                    <Button variant="outline" @click="closeReportDialog">Annuler</Button>
                    <Button :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
