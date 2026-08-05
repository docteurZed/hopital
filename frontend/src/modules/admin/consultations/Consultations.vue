<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { AdminWrapper, AdminListToolbar, AdminServerPagination } from '../components'
import { Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldError, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow, Textarea } from '@/components'
import { ConsultationService, OrderService } from '@/services'
import type { OrderV2Record } from '@/types'
import { formatDate } from '@/lib/utils'
import { toast } from 'vue-sonner'
import { Pencil, Plus, Stethoscope, Trash } from 'lucide-vue-next'

const router = useRouter()
const search = ref('')
const consultations = ref<any[]>([])
const loading = ref(false)
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

const consultationDialogOpen = ref(false)
const consultationMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedConsultation = ref<any>(null)
const submitting = ref(false)

const form = ref({
    order_item_id: '',
    doctor_id: '',
    chief_complaint: '',
    history: '',
    physical_exam: '',
    diagnosis: '',
    treatment_plan: '',
})

const constantes = ref<any[]>([])
const medicalInfos = ref<any[]>([])
const formErrors = ref<Record<string, string>>({})
const doctors = ref<any[]>([])
const orderItems = ref<any[]>([])
const allConstantes = ref<any[]>([])
const allMedicalInfos = ref<any[]>([])

const constanteForm = ref({ constante_id: '', value: '', unit: '', normality_status: 'normal' })
const medicalInfoForm = ref({ medical_info_id: '', value: [] })

async function fetchConsultations(page = 1) {
    loading.value = true
    try {
        // À connecter avec le vrai service une fois implémenté
        consultations.value = []
        meta.value = { current_page: 1, last_page: 1, per_page: 10, total: 0 }
    } catch {
        toast.error('Erreur lors du chargement.')
    } finally {
        loading.value = false
    }
}

function submitSearch() {
    fetchConsultations(1)
}

function onSearchInput(value: string) {
    search.value = value
    if (value.trim() === '') fetchConsultations(1)
}

function openAdd() {
    selectedConsultation.value = null
    consultationMode.value = 'create'
    form.value = {
        order_item_id: '',
        doctor_id: '',
        chief_complaint: '',
        history: '',
        physical_exam: '',
        diagnosis: '',
        treatment_plan: '',
    }
    constantes.value = []
    medicalInfos.value = []
    formErrors.value = {}
    consultationDialogOpen.value = true
}

function openEdit(consultation: any) {
    selectedConsultation.value = consultation
    consultationMode.value = 'edit'
    form.value = { ...consultation }
    constantes.value = consultation.constantes || []
    medicalInfos.value = consultation.medical_infos || []
    formErrors.value = {}
    consultationDialogOpen.value = true
}

function openView(consultation: any) {
    selectedConsultation.value = consultation
    consultationMode.value = 'view'
    consultationDialogOpen.value = true
}

function closeConsultationDialog() {
    consultationDialogOpen.value = false
    consultationMode.value = null
    selectedConsultation.value = null
    submitting.value = false
}

function addConstante() {
    if (!constanteForm.value.constante_id || !constanteForm.value.value) {
        toast.error('Remplissez tous les champs de la constante.')
        return
    }
    constantes.value.push({ ...constanteForm.value })
    constanteForm.value = { constante_id: '', value: '', unit: '', normality_status: 'normal' }
}

function removeConstante(index: number) {
    constantes.value.splice(index, 1)
}

function addMedicalInfo() {
    if (!medicalInfoForm.value.medical_info_id || medicalInfoForm.value.value.length === 0) {
        toast.error('Remplissez les champs de l\'information médicale.')
        return
    }
    medicalInfos.value.push({ ...medicalInfoForm.value, value: [...medicalInfoForm.value.value] })
    medicalInfoForm.value = { medical_info_id: '', value: [] }
}

function removeMedicalInfo(index: number) {
    medicalInfos.value.splice(index, 1)
}

async function submitForm() {
    if (submitting.value) return
    submitting.value = true
    try {
        // À connecter avec le vrai service
        toast.success(consultationMode.value === 'create' ? 'Consultation créée.' : 'Consultation mise à jour.')
        await fetchConsultations()
        closeConsultationDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(fetchConsultations)
</script>

<template>
    <AdminWrapper title="Consultations">
        <template #actions>
            <AdminListToolbar
                :search="search"
                placeholder="Patient, diagnostic..."
                action-label="Nouvelle consultation"
                @update:search="onSearchInput"
                @search="submitSearch"
                @action="openAdd"
            />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <Stethoscope class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ meta.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead>Motif</TableHead>
                        <TableHead>Diagnostic</TableHead>
                        <TableHead>Médecin</TableHead>
                        <TableHead>Date</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in 5" :key="i" class="animate-pulse border-b">
                            <TableCell v-for="col in 5" :key="col">
                                <div class="h-4 bg-muted rounded-full" :style="{ width: Math.random() * 40 + 40 + '%' }" />
                            </TableCell>
                        </TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="consultation in consultations" :key="consultation.id" class="group border-b hover:bg-muted/10">
                            <TableCell class="font-medium">{{ consultation.chief_complaint }}</TableCell>
                            <TableCell><span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded">{{ consultation.diagnosis || '—' }}</span></TableCell>
                            <TableCell>{{ consultation.doctor?.name }}</TableCell>
                            <TableCell class="text-xs text-muted-foreground">{{ consultation.created_at ? new Date(consultation.created_at).toLocaleDateString('fr') : '—' }}</TableCell>
                            <TableCell class="space-x-2">
                                <Button size="sm" variant="outline" @click="openView(consultation)">Voir</Button>
                                <Button size="sm" variant="outline" @click="openEdit(consultation)"><Pencil class="w-4 h-4" /></Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="consultations.length === 0">
                            <TableCell colspan="5" class="text-center text-muted-foreground py-8">Aucune consultation trouvée.</TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="meta" @change="fetchConsultations" />

        <Dialog v-model:open="consultationDialogOpen">
            <DialogContent class="max-w-2xl max-h-96 overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{ consultationMode === 'create' ? 'Nouvelle consultation' : consultationMode === 'edit' ? 'Modifier la consultation' : 'Détails de la consultation' }}</DialogTitle>
                </DialogHeader>

                <div v-if="consultationMode !== 'view'" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <Field>
                            <FieldLabel>Ordre</FieldLabel>
                            <Select v-model="form.order_item_id" :disabled="consultationMode === 'edit'">
                                <SelectTrigger>
                                    <SelectValue placeholder="Sélectionner..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="item in orderItems" :key="item.id" :value="item.id">{{ item.id }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>
                        <Field>
                            <FieldLabel>Médecin</FieldLabel>
                            <Select v-model="form.doctor_id">
                                <SelectTrigger>
                                    <SelectValue placeholder="Sélectionner..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="doc in doctors" :key="doc.id" :value="doc.id">{{ doc.name }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>
                    </div>

                    <Field>
                        <FieldLabel>Motif de consultation</FieldLabel>
                        <Textarea v-model="form.chief_complaint" placeholder="Résumé du motif de visite..." />
                        <FieldError v-if="formErrors.chief_complaint">{{ formErrors.chief_complaint }}</FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>Antécédents</FieldLabel>
                        <Textarea v-model="form.history" placeholder="Historique médical pertinent..." />
                    </Field>

                    <Field>
                        <FieldLabel>Examen physique</FieldLabel>
                        <Textarea v-model="form.physical_exam" placeholder="Constatations de l'examen physique..." />
                    </Field>

                    <Field>
                        <FieldLabel>Diagnostic</FieldLabel>
                        <Textarea v-model="form.diagnosis" placeholder="Diagnostic établi..." />
                        <FieldError v-if="formErrors.diagnosis">{{ formErrors.diagnosis }}</FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>Plan de traitement</FieldLabel>
                        <Textarea v-model="form.treatment_plan" placeholder="Plan de traitement recommandé..." />
                    </Field>

                    <div class="border-t pt-4">
                        <h3 class="font-semibold mb-3">Constantes vitales</h3>
                        <div class="space-y-2 mb-3">
                            <div v-for="(c, idx) in constantes" :key="idx" class="flex justify-between items-center bg-muted/30 p-2 rounded text-sm">
                                <span>{{ c.value }} {{ c.unit }}</span>
                                <Button size="sm" variant="outline" @click="removeConstante(idx)"><Trash class="w-3 h-3" /></Button>
                            </div>
                        </div>
                        <div class="flex gap-2 mb-2">
                            <Select v-model="constanteForm.constante_id" class="flex-1">
                                <SelectTrigger>
                                    <SelectValue placeholder="Constante..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="c in allConstantes" :key="c.id" :value="c.id">{{ c.name }}</SelectItem>
                                </SelectContent>
                            </Select>
                            <Input v-model="constanteForm.value" type="number" placeholder="Valeur" class="w-20" />
                            <Input v-model="constanteForm.unit" placeholder="Unité" class="w-16" />
                            <Button @click="addConstante" size="sm">Ajouter</Button>
                        </div>
                    </div>

                    <div class="border-t pt-4">
                        <h3 class="font-semibold mb-3">Informations médicales</h3>
                        <div class="space-y-2 mb-3 max-h-32 overflow-y-auto">
                            <div v-for="(mi, idx) in medicalInfos" :key="idx" class="flex justify-between items-center bg-muted/30 p-2 rounded text-sm">
                                <span>{{ mi.medical_info_id }}: {{ mi.value.join(', ') }}</span>
                                <Button size="sm" variant="outline" @click="removeMedicalInfo(idx)"><Trash class="w-3 h-3" /></Button>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <Select v-model="medicalInfoForm.medical_info_id" class="flex-1">
                                <SelectTrigger>
                                    <SelectValue placeholder="Info médicale..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="mi in allMedicalInfos" :key="mi.id" :value="mi.id">{{ mi.name }}</SelectItem>
                                </SelectContent>
                            </Select>
                            <Input v-model="medicalInfoForm.value" placeholder="Valeur" class="flex-1" />
                            <Button @click="addMedicalInfo" size="sm">Ajouter</Button>
                        </div>
                    </div>
                </div>

                <div v-else class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-muted-foreground">Motif</p>
                        <p class="font-semibold">{{ selectedConsultation?.chief_complaint }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Diagnostic</p>
                        <p class="font-semibold">{{ selectedConsultation?.diagnosis }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Antécédents</p>
                        <p class="whitespace-pre-wrap text-xs">{{ selectedConsultation?.history }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Examen physique</p>
                        <p class="whitespace-pre-wrap text-xs">{{ selectedConsultation?.physical_exam }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Plan de traitement</p>
                        <p class="whitespace-pre-wrap text-xs">{{ selectedConsultation?.treatment_plan }}</p>
                    </div>
                </div>

                <DialogFooter v-if="consultationMode !== 'view'">
                    <Button variant="outline" @click="closeConsultationDialog">Annuler</Button>
                    <Button :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
