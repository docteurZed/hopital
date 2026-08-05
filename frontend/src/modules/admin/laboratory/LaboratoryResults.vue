<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper, AdminListToolbar, AdminServerPagination } from '../components'
import { Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow, Textarea } from '@/components'
import { LaboratoryService } from '@/services'
import type { LaboratoryResultRecord, PaginationMeta } from '@/types'
import { toast } from 'vue-sonner'
import { Pencil, Plus, CheckCircle, Clock, Beaker } from 'lucide-vue-next'

const search = ref('')
const results = ref<LaboratoryResultRecord[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(false)

const resultDialogOpen = ref(false)
const resultMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedResult = ref<any>(null)
const submitting = ref(false)

const form = ref({
    order_item_id: '',
    conclusion: '',
    analytes: [] as { analyte_name: string; value: string }[],
})

const formErrors = ref<Record<string, string>>({})

async function fetchResults(page = 1) {
    loading.value = true
    try {
        const response = await LaboratoryService.getResults({ page, per_page: meta.value.per_page, search: search.value })
        results.value = response.data || []
        meta.value = response.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0 }
    } catch {
        toast.error('Erreur lors du chargement.')
    } finally {
        loading.value = false
    }
}

function submitSearch() {
    fetchResults(1)
}

function onSearchInput(value: string) {
    search.value = value
    if (value.trim() === '') fetchResults(1)
}

function openAdd() {
    selectedResult.value = null
    resultMode.value = 'create'
    form.value = {
        order_item_id: '',
        conclusion: '',
        analytes: [{ analyte_name: '', value: '' }],
    }
    formErrors.value = {}
    resultDialogOpen.value = true
}

function openEdit(result: any) {
    selectedResult.value = result
    resultMode.value = 'edit'
    form.value = { ...result }
    formErrors.value = {}
    resultDialogOpen.value = true
}

function openView(result: any) {
    selectedResult.value = result
    resultMode.value = 'view'
    resultDialogOpen.value = true
}

function closeResultDialog() {
    resultDialogOpen.value = false
    resultMode.value = null
    selectedResult.value = null
    submitting.value = false
}

function addAnalyte() {
    form.value.analytes.push({ analyte_name: '', value: '' })
}

function removeAnalyte(index: number) {
    form.value.analytes.splice(index, 1)
}

async function submitForm() {
    if (submitting.value) return
    submitting.value = true
    try {
        // À connecter avec le vrai service
        toast.success(resultMode.value === 'create' ? 'Résultat enregistré.' : 'Résultat mis à jour.')
        await fetchResults()
        closeResultDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

const statuses = {
    pending: { label: 'En attente', color: 'bg-yellow-100 text-yellow-700', icon: Clock },
    validated: { label: 'Validé', color: 'bg-green-100 text-green-700', icon: CheckCircle },
}

onMounted(fetchResults)
</script>

<template>
    <AdminWrapper title="Laboratoire - Résultats">
        <template #actions>
            <AdminListToolbar
                :search="search"
                placeholder="Analyte, conclusion..."
                action-label="Nouveau résultat"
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
                <p class="text-2xl font-bold leading-none text-yellow-600">{{ results.filter(r => r.status === 'pending').length }}</p>
                <p class="text-xs text-muted-foreground">En attente</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
                    <CheckCircle class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-emerald-600">{{ results.filter(r => r.validated_at).length }}</p>
                <p class="text-xs text-muted-foreground">Validés</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead>ID</TableHead>
                        <TableHead>Order Item</TableHead>
                        <TableHead>Conclusion</TableHead>
                        <TableHead>Analytes</TableHead>
                        <TableHead>Statut</TableHead>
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
                        <TableRow v-for="result in results" :key="result.id" class="group border-b hover:bg-muted/10">
                            <TableCell class="font-medium">#{{ result.id }}</TableCell>
                            <TableCell><code class="text-xs bg-muted px-2 py-1 rounded">{{ result.order_item_id }}</code></TableCell>
                            <TableCell class="text-sm">{{ result.conclusion || '—' }}</TableCell>
                            <TableCell class="text-xs">{{ result.items?.length || 0 }}</TableCell>
                            <TableCell>
                                <span v-if="result.validated_at" class="text-xs px-2 py-1 rounded bg-green-100 text-green-700">Validé</span>
                                <span v-else class="text-xs px-2 py-1 rounded bg-yellow-100 text-yellow-700">En attente</span>
                            </TableCell>
                            <TableCell class="space-x-2">
                                <Button size="sm" variant="outline" @click="openView(result)">Voir</Button>
                                <Button size="sm" variant="outline" @click="openEdit(result)"><Pencil class="w-4 h-4" /></Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="results.length === 0">
                            <TableCell colspan="6" class="text-center text-muted-foreground py-8">Aucun résultat trouvé.</TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="meta" @change="fetchResults" />

        <Dialog v-model:open="resultDialogOpen">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{ resultMode === 'create' ? 'Nouveau résultat' : resultMode === 'edit' ? 'Modifier le résultat' : 'Détails du résultat' }}</DialogTitle>
                </DialogHeader>
                <div v-if="resultMode !== 'view'" class="space-y-4">
                    <Field>
                        <FieldLabel>Order Item</FieldLabel>
                        <Input v-model="form.order_item_id" type="number" placeholder="ID" />
                    </Field>
                    <Field>
                        <FieldLabel>Conclusion</FieldLabel>
                        <Textarea v-model="form.conclusion" placeholder="Conclusion générale..." />
                    </Field>
                    <div class="border-t pt-4">
                        <h3 class="font-semibold mb-3">Analytes</h3>
                        <div class="space-y-2 mb-3">
                            <div v-for="(a, idx) in form.analytes" :key="idx" class="grid grid-cols-2 gap-2">
                                <Input v-model="a.analyte_name" placeholder="Nom de l'analyte" />
                                <Input v-model="a.value" placeholder="Valeur" />
                            </div>
                        </div>
                        <Button size="sm" variant="outline" @click="addAnalyte"><Plus class="w-4 h-4 mr-2" /> Ajouter</Button>
                    </div>
                </div>
                <div v-else class="space-y-2">
                    <div>
                        <p class="text-xs text-muted-foreground">Conclusion</p>
                        <p class="whitespace-pre-wrap text-sm">{{ selectedResult?.conclusion || '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground mb-2">Analytes</p>
                        <div class="space-y-1">
                            <div v-for="(item, idx) in selectedResult?.items" :key="idx" class="text-xs bg-muted/30 p-2 rounded">
                                {{ item.analyte_name }}: {{ item.value }}
                            </div>
                        </div>
                    </div>
                </div>
                <DialogFooter v-if="resultMode !== 'view'">
                    <Button variant="outline" @click="closeResultDialog">Annuler</Button>
                    <Button :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
