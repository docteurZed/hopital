<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldError, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { Pencil, Plus, Trash } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const router = useRouter()
const route = useRoute()
const medicationId = computed(() => route.params.medicationId)

const medication = ref<any>(null)
const dosages = ref<any[]>([])
const loading = ref(false)
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

const dosageDialogOpen = ref(false)
const dosageMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedDosage = ref<any>(null)
const submitting = ref(false)

const forms = ref<{ medication_form_id: string; strength: string }[]>([
    { medication_form_id: '', strength: '' },
])
const medicationForms = ref<any[]>([])

async function fetchMedication() {
    // À connecter avec le vrai service
}

async function fetchDosages(page = 1) {
    loading.value = true
    try {
        // À connecter avec le vrai service
        dosages.value = []
    } finally {
        loading.value = false
    }
}

function openAdd() {
    selectedDosage.value = null
    dosageMode.value = 'create'
    forms.value = [{ medication_form_id: '', strength: '' }]
    dosageDialogOpen.value = true
}

function openEdit(dosage: any) {
    selectedDosage.value = dosage
    dosageMode.value = 'edit'
    forms.value = [{ medication_form_id: dosage.medication_form_id, strength: dosage.strength }]
    dosageDialogOpen.value = true
}

function openView(dosage: any) {
    selectedDosage.value = dosage
    dosageMode.value = 'view'
    dosageDialogOpen.value = true
}

function addForm() {
    forms.value.push({ medication_form_id: '', strength: '' })
}

function removeForm(index: number) {
    forms.value.splice(index, 1)
}

function closeDosageDialog() {
    dosageDialogOpen.value = false
    dosageMode.value = null
}

async function submitForm() {
    if (submitting.value) return
    submitting.value = true
    try {
        // À connecter avec le vrai service
        toast.success(dosageMode.value === 'create' ? 'Dosage ajouté.' : 'Dosage mis à jour.')
        await fetchDosages()
        closeDosageDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    await fetchMedication()
    await fetchDosages()
})
</script>

<template>
    <AdminWrapper :title="`Dosages - ${medication?.name || 'Chargement...'}`">
        <template #actions>
            <Button @click="router.back()" variant="outline">Retour</Button>
            <Button @click="openAdd" size="sm"><Plus class="w-4 h-4 mr-2" /> Ajouter</Button>
        </template>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead>Forme</TableHead>
                        <TableHead>Dosage</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="dosage in dosages" :key="dosage.id" class="border-b hover:bg-muted/10">
                        <TableCell>{{ dosage.form?.name }}</TableCell>
                        <TableCell class="font-medium">{{ dosage.strength }}</TableCell>
                        <TableCell class="space-x-2">
                            <Button size="sm" variant="outline" @click="openView(dosage)">Voir</Button>
                            <Button size="sm" variant="outline" @click="openEdit(dosage)"><Pencil class="w-4 h-4" /></Button>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="dosages.length === 0">
                        <TableCell colspan="3" class="text-center text-muted-foreground py-8">Aucun dosage.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Dialog v-model:open="dosageDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ dosageMode === 'create' ? 'Ajouter des dosages' : 'Modifier le dosage' }}</DialogTitle>
                </DialogHeader>
                <div v-if="dosageMode !== 'view'" class="space-y-4 max-h-80 overflow-y-auto">
                    <div v-for="(form, idx) in forms" :key="idx" class="flex gap-2 pb-2 border-b">
                        <Field class="flex-1">
                            <FieldLabel>Forme</FieldLabel>
                            <Select v-model="form.medication_form_id">
                                <SelectTrigger>
                                    <SelectValue placeholder="Sélectionner..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="frm in medicationForms" :key="frm.id" :value="frm.id">{{ frm.name }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>
                        <Field class="flex-1">
                            <FieldLabel>Dosage (ex. 500mg)</FieldLabel>
                            <Input v-model="form.strength" placeholder="500mg" />
                        </Field>
                        <div class="flex items-end">
                            <Button v-if="forms.length > 1" size="sm" variant="outline" @click="removeForm(idx)"><Trash class="w-4 h-4" /></Button>
                        </div>
                    </div>
                    <Button size="sm" variant="outline" @click="addForm"><Plus class="w-4 h-4 mr-2" /> Ajouter une ligne</Button>
                </div>
                <DialogFooter v-if="dosageMode !== 'view'">
                    <Button variant="outline" @click="closeDosageDialog">Annuler</Button>
                    <Button :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
