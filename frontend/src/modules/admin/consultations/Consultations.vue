<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { AdminWrapper, AdminListToolbar, AdminServerPagination, NewEncounterDialog } from '../components'
import { Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldError, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow, Textarea } from '@/components'
import { ConsultationService, UnitsService } from '@/services'
import { useConstantes, useMedicalInfos } from '@/composables'
import { formatDate } from '@/lib/utils'
import { UnitType, type Units } from '@/types'
import { PermissionEnum } from '@/types'
import { useAuthStore } from '@/stores'
import { toast } from 'vue-sonner'
import { Activity, Clock3, Eye, Play, Search, Stethoscope, Trash } from 'lucide-vue-next'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const search = ref('')
const unitId = ref('all')
const units = ref<Units[]>([])
const consultations = ref<any[]>([])
const loading = ref(false)
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const consultationDialogOpen = ref(false)
const consultationMode = ref<'create' | 'edit' | 'view' | 'complete' | null>(null)
const selectedConsultation = ref<any>(null)
const submitting = ref(false)
const constanteAbnormalFlags = ref<Record<string, any>>({})

const form = ref({
    order_item_id: '',
    doctor_id: '',
    chief_complaint: '',
    history: '',
    physical_exam: '',
    diagnostic: '',
    treatment_plan: '',
})

const constantes = ref<any[]>([])
const medicalInfos = ref<any[]>([])
const formErrors = ref<Record<string, string>>({})
const doctors = ref<any[]>([])
const orderItems = ref<any[]>([])
const allConstantes = ref<any[]>([])
const allMedicalInfos = ref<any[]>([])
const { fetchActiveConstantes, activeConstantes } = useConstantes()
const { fetchActiveMedicalInfos, activeMedicalInfos } = useMedicalInfos()

const constanteForm = ref({ constante_id: '', value: '', comment: '' })
const medicalInfoForm = ref<{ medical_info_id: string; value: string; comment: string }>({
    medical_info_id: '',
    value: '',
    comment: '',
})

async function fetchConsultations(page = 1) {
    loading.value = true
    try {
        const response = await ConsultationService.queue({
            page,
            per_page: 10,
            all: 1,
            unit_id: unitId.value === 'all' ? undefined : Number(unitId.value),
        })
        consultations.value = response.data
        meta.value = response.meta
        const selectedOrderItemId = Number(route.query.order_item_id)
        const selectedItem = consultations.value.find((item) => item.id === selectedOrderItemId)
        if (selectedItem) {
            openEdit(selectedItem)
            router.replace({ query: { ...route.query, order_item_id: undefined } })
        }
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

function changeUnit(value: string) {
    unitId.value = value
    fetchConsultations(1)
}

function consultationStatusLabel(status: string): string {
    return {
        ready: 'En attente',
        in_progress: 'En cours',
        completed: 'Terminée',
        cancelled: 'Annulée',
    }[status] ?? status
}

function consultationStatusClass(status: string): string {
    return {
        ready: 'bg-amber-100 text-amber-700',
        in_progress: 'bg-emerald-100 text-emerald-700',
        completed: 'bg-slate-100 text-slate-700',
        cancelled: 'bg-rose-100 text-rose-700',
    }[status] ?? 'bg-muted text-muted-foreground'
}

async function startConsultation(item: any) {
    try {
        await ConsultationService.start(item.id)
        toast.success('Consultation démarrée.')
        router.push({ name: 'admin.consultations.execute', params: { orderItemId: item.id } })
    } catch {
        toast.error('Impossible de démarrer la consultation.')
    }
}

function openEdit(consultation: any) {
    router.push({ name: 'admin.consultations.execute', params: { orderItemId: consultation.id } })
}

async function completeConsultation() {
    if (!selectedConsultation.value?.id) {
        toast.error('Erreur: consultation introuvable.')
        return
    }
    if (!form.value.diagnostic) {
        toast.error('Le diagnostic est obligatoire pour terminer la consultation.')
        return
    }
    submitting.value = true
    try {
        await ConsultationService.complete(selectedConsultation.value.id)
        toast.success('Consultation terminée avec succès.')
        await fetchConsultations(meta.value.current_page)
        closeConsultationDialog()
    } catch (error: any) {
        toast.error(error.response?.data?.message ?? 'Impossible de terminer la consultation.')
    } finally {
        submitting.value = false
    }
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
    constanteForm.value = { constante_id: '', value: '', comment: '' }
}

function removeConstante(index: number) {
    constantes.value.splice(index, 1)
}

function addMedicalInfo() {
    if (!medicalInfoForm.value.medical_info_id || medicalInfoForm.value.value === '') {
        toast.error('Remplissez les champs de l\'information médicale.')
        return
    }
    medicalInfos.value.push({ ...medicalInfoForm.value })
    medicalInfoForm.value = { medical_info_id: '', value: '', comment: '' }
}

function removeMedicalInfo(index: number) {
    medicalInfos.value.splice(index, 1)
}

async function submitForm() {
    if (submitting.value) return
    if (!form.value.order_item_id) {
        toast.error('Sélectionnez une commande de consultation.')
        return
    }
    submitting.value = true
    try {
        await ConsultationService.save(Number(form.value.order_item_id), {
            doctor_id: form.value.doctor_id ? Number(form.value.doctor_id) : null,
            chief_complaint: form.value.chief_complaint || null,
            history: form.value.history || null,
            physical_exam: form.value.physical_exam || null,
            diagnostic: form.value.diagnostic || null,
            treatment_plan: form.value.treatment_plan || null,
            constantes: constantes.value,
            medical_infos: medicalInfos.value,
        })
        toast.success(consultationMode.value === 'create' ? 'Consultation créée.' : 'Consultation mise à jour.')
        await fetchConsultations()
        closeConsultationDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    allConstantes.value = activeConstantes.value
    allMedicalInfos.value = activeMedicalInfos.value
    await Promise.all([
        fetchActiveConstantes(),
        fetchActiveMedicalInfos(),
        UnitsService.getActiveUnits().then((activeUnits) => { units.value = activeUnits.filter((unit) => unit.type === UnitType.CLINIC) }),
        fetchConsultations(),
    ])
    allConstantes.value = activeConstantes.value
    allMedicalInfos.value = activeMedicalInfos.value
})
</script>

<template>
    <AdminWrapper title="Consultations">
        <template #actions>
            <Select :model-value="unitId" @update:model-value="(value) => changeUnit(String(value))">
                <SelectTrigger class="w-56">
                    <SelectValue placeholder="Tous les services" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Tous les services</SelectItem>
                    <SelectItem v-for="unit in units" :key="unit.id" :value="String(unit.id)">{{ unit.name }}</SelectItem>
                </SelectContent>
            </Select>
            <AdminListToolbar
                :search="search"
                placeholder="Patient, diagnostic..."
                actions-class="ml-0"
                @update:search="onSearchInput"
                @search="submitSearch"
            >
                <NewEncounterDialog
                    v-if="auth.can(PermissionEnum.CREATE_CONSULTATIONS)"
                    module-type="consultation"
                    trigger-label="Nouvelle consultation"
                    @created="(payload) => router.push({ name: 'admin.consultations.execute', params: { orderItemId: payload.orderItemId } })"
                />
            </AdminListToolbar>
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <Stethoscope class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ meta.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950 flex items-center justify-center mb-1">
                    <Clock3 class="w-4 h-4 text-amber-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-amber-600">{{ consultations.filter((item) => item.workflow_status === 'ready').length }}</p>
                <p class="text-xs text-muted-foreground">En attente</p>
            </div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
                    <Activity class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-emerald-600">{{ consultations.filter((item) => item.workflow_status === 'in_progress').length }}</p>
                <p class="text-xs text-muted-foreground">En cours</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Patient</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Prestation</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Unité</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Statut</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Arrivée</TableHead>
                        <TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">Actions</TableHead>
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
                        <TableRow v-for="consultation in consultations" :key="consultation.id" class="group border-b border-border/50 hover:bg-muted/10 transition-colors">
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-primary/10 flex items-center justify-center"><span class="text-xs font-bold text-primary">{{ consultation.order?.visit?.patient?.full_name?.slice(0, 2).toUpperCase() ?? '—' }}</span></div>
                                    <p class="text-sm font-semibold">{{ consultation.order?.visit?.patient?.full_name || consultation.order?.visit?.patient?.name || 'Patient' }}</p>
                                </div>
                            </TableCell>
                            <TableCell class="text-sm">{{ consultation.prestation_unit?.prestation?.name || 'Consultation' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ consultation.order?.unit?.name || '—' }}</TableCell>
                            <TableCell><span class="inline-flex rounded-full px-2 py-1 text-xs font-medium" :class="consultationStatusClass(consultation.workflow_status)">{{ consultationStatusLabel(consultation.workflow_status) }}</span></TableCell>
                            <TableCell class="text-xs text-muted-foreground">{{ consultation.order?.visit?.arrival_at ? formatDate(consultation.order.visit.arrival_at, true) : '—' }}</TableCell>
                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button v-if="consultation.workflow_status === 'ready'" variant="ghost" size="icon" class="h-8 w-8" title="Prendre en charge" @click="startConsultation(consultation)"><Play class="w-3.5 h-3.5" /></Button>
                                    <Button v-if="consultation.workflow_status !== 'ready'" variant="ghost" size="icon" class="h-8 w-8" title="Ouvrir le dossier" @click="openEdit(consultation)"><Eye class="w-3.5 h-3.5" /></Button>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="consultations.length === 0">
                            <TableCell colspan="6" class="text-center py-6 text-muted-foreground"><div class="flex flex-col items-center gap-2"><div class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center"><Search class="w-6 h-6 opacity-30" /></div><p>Aucune consultation trouvée.</p></div></TableCell>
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
                            <FieldLabel>Commande</FieldLabel>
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
                        <Textarea v-model="form.diagnostic" placeholder="Diagnostic établi..." />
                        <FieldError v-if="formErrors.diagnostic">{{ formErrors.diagnostic }}</FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>Plan de traitement</FieldLabel>
                        <Textarea v-model="form.treatment_plan" placeholder="Plan de traitement recommandé..." />
                    </Field>

                    <div class="border-t pt-4">
                        <h3 class="font-semibold mb-3">Constantes vitales</h3>
                        <div class="space-y-2 mb-3">
                            <div v-for="(c, idx) in constantes" :key="idx" class="flex justify-between items-center p-2 rounded text-sm" :class="{
                                'bg-red-100 dark:bg-red-900/30': constanteAbnormalFlags[c.id]?.abnormal,
                                'bg-green-100 dark:bg-green-900/30': constanteAbnormalFlags[c.id]?.abnormal === false,
                                'bg-muted/30': constanteAbnormalFlags[c.id]?.abnormal === null,
                            }">
                                <span>
                                    {{ c.constante?.name || c.constante_id }} : {{ c.value }}
                                    <span v-if="constanteAbnormalFlags[c.id]?.abnormal" class="text-xs text-red-600 dark:text-red-400 ml-2">(Hors norme)</span>
                                    <span v-if="constanteAbnormalFlags[c.id]?.reference_min !== null" class="text-xs text-muted-foreground ml-2">
                                        ({{ constanteAbnormalFlags[c.id].reference_min }} - {{ constanteAbnormalFlags[c.id].reference_max }})
                                    </span>
                                </span>
                                <Button v-if="consultationMode === 'edit'" size="sm" variant="outline" @click="removeConstante(idx)"><Trash class="w-3 h-3" /></Button>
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
                            <Button @click="addConstante" size="sm">Ajouter</Button>
                        </div>
                    </div>

                    <div class="border-t pt-4">
                        <h3 class="font-semibold mb-3">Informations médicales</h3>
                        <div class="space-y-2 mb-3 max-h-32 overflow-y-auto">
                            <div v-for="(mi, idx) in medicalInfos" :key="idx" class="flex justify-between items-center bg-muted/30 p-2 rounded text-sm">
                                <span>{{ mi.medical_info?.label || mi.medical_info_id }}: {{ Array.isArray(mi.value) ? mi.value.join(', ') : mi.value }}</span>
                                <Button size="sm" variant="outline" @click="removeMedicalInfo(idx)"><Trash class="w-3 h-3" /></Button>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <Select v-model="medicalInfoForm.medical_info_id" class="flex-1">
                                <SelectTrigger>
                                    <SelectValue placeholder="Info médicale..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="mi in allMedicalInfos" :key="mi.id" :value="mi.id">{{ mi.label }}</SelectItem>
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
                        <p class="font-semibold">{{ selectedConsultation?.diagnostic }}</p>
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
                    <Button v-if="consultationMode === 'edit'" :disabled="submitting" variant="outline" @click="submitForm">Enregistrer le brouillon</Button>
                    <Button v-if="consultationMode === 'edit'" :disabled="submitting || !form.diagnostic" @click="completeConsultation">Terminer la consultation</Button>
                    <Button v-else :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
