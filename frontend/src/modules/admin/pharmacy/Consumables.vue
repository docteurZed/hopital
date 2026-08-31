<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AdminWrapper, AdminListToolbar, AdminServerPagination } from '../components'
import { Badge, Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Switch, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { ConsumablesService } from '@/services'
import type { ConsumableRecord, PaginationMeta } from '@/types'
import { toast } from 'vue-sonner'
import { Boxes, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next'

const search = ref('')
const consumables = ref<ConsumableRecord[]>([])
const loading = ref(false)
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

const dialogOpen = ref(false)
const editingId = ref<number | null>(null)
const form = ref({ name: '', category: '', unit: '', is_active: true })

async function fetchConsumables(page = 1) {
    loading.value = true
    try {
        const response = await ConsumablesService.getAll({ page, per_page: meta.value.per_page, search: search.value.trim() || undefined })
        consumables.value = response.data
        meta.value = response.meta
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de charger les consommables.') }
    finally { loading.value = false }
}

function submitSearch() { fetchConsumables(1) }
function clearSearch() { search.value = ''; fetchConsumables(1) }

function openCreate() {
    editingId.value = null
    form.value = { name: '', category: '', unit: '', is_active: true }
    dialogOpen.value = true
}

function openEdit(consumable: ConsumableRecord) {
    editingId.value = consumable.id
    form.value = { name: consumable.name, category: consumable.category ?? '', unit: consumable.unit ?? '', is_active: consumable.is_active }
    dialogOpen.value = true
}

async function save() {
    if (!form.value.name.trim()) { toast.error('Le nom est obligatoire.'); return }
    const payload = { name: form.value.name.trim(), category: form.value.category || null, unit: form.value.unit || null, is_active: form.value.is_active }
    try {
        if (editingId.value) await ConsumablesService.update(editingId.value, payload)
        else await ConsumablesService.create(payload)
        dialogOpen.value = false
        await fetchConsumables(meta.value.current_page)
        toast.success('Consommable enregistré.')
    } catch (error: any) { toast.error(error?.message ?? 'Impossible d’enregistrer ce consommable.') }
}

async function remove(consumable: ConsumableRecord) {
    if (!confirm(`Supprimer « ${consumable.name} » ?`)) return
    try { await ConsumablesService.delete(consumable.id); await fetchConsumables(meta.value.current_page); toast.success('Consommable supprimé.') }
    catch { toast.error('Impossible de supprimer ce consommable.') }
}

onMounted(() => fetchConsumables())
</script>

<template>
    <AdminWrapper title="Pharmacie - Consommables">
        <template #actions>
            <AdminListToolbar v-model:search="search" placeholder="Nom, code, catégorie..." @search="submitSearch" @clear="clearSearch" />
            <Button class="gap-2" @click="openCreate"><Plus class="w-4 h-4" /> Ajouter un consommable</Button>
        </template>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20">
                        <TableHead>Nom</TableHead>
                        <TableHead>Catégorie</TableHead>
                        <TableHead>Unité</TableHead>
                        <TableHead>Stock total</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="loading"><TableCell colspan="6" class="py-8 text-center text-muted-foreground">Chargement...</TableCell></TableRow>
                    <template v-else>
                        <TableRow v-for="consumable in consumables" :key="consumable.id">
                            <TableCell>
                                <p class="font-medium">{{ consumable.name }}</p>
                                <code class="text-xs text-muted-foreground">{{ consumable.code }}</code>
                            </TableCell>
                            <TableCell class="text-sm">{{ consumable.category ?? '—' }}</TableCell>
                            <TableCell class="text-sm">{{ consumable.unit ?? '—' }}</TableCell>
                            <TableCell><Badge :variant="consumable.total_quantity_on_hand <= 10 ? 'destructive' : 'outline'">{{ consumable.total_quantity_on_hand }}</Badge></TableCell>
                            <TableCell><Badge :variant="consumable.is_active ? 'default' : 'outline'">{{ consumable.is_active ? 'Actif' : 'Inactif' }}</Badge></TableCell>
                            <TableCell><div class="flex gap-1"><Button variant="ghost" size="icon" title="Modifier" @click="openEdit(consumable)"><Pencil class="w-4 h-4" /></Button><Button variant="ghost" size="icon" title="Supprimer" @click="remove(consumable)"><Trash2 class="w-4 h-4 text-destructive" /></Button></div></TableCell>
                        </TableRow>
                        <TableRow v-if="!consumables.length"><TableCell colspan="6" class="py-8 text-center text-muted-foreground"><Boxes class="mx-auto mb-2 w-5 h-5 opacity-40" />Aucun consommable configuré.</TableCell></TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page" :per-page="meta.per_page" @page-change="(page) => fetchConsumables(page)" @per-page-change="(perPage) => { meta.per_page = perPage; fetchConsumables(1) }" />

        <Dialog v-model:open="dialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ editingId ? 'Modifier le consommable' : 'Ajouter un consommable' }}</DialogTitle>
                    <DialogDescription>Seringues, sparadrap, solutés, gants... tout consommable différent des médicaments.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4">
                    <Field><FieldLabel>Nom</FieldLabel><Input v-model="form.name" placeholder="Ex: Seringue 5ml" /></Field>
                    <Field><FieldLabel>Catégorie</FieldLabel><Input v-model="form.category" placeholder="Ex: Matériel d'injection" /></Field>
                    <Field><FieldLabel>Unité</FieldLabel><Input v-model="form.unit" placeholder="Ex: pièce, boîte, flacon" /></Field>
                    <label class="flex items-center gap-3 text-sm"><Switch v-model="form.is_active" /> Actif</label>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="dialogOpen = false">Annuler</Button>
                    <Button @click="save">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
