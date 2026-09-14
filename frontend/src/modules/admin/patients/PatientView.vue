<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
    Badge,
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Field,
    FieldLabel,
    Input,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    Switch,
    Textarea,
} from '@/components'
import { AdminWrapper, NewEncounterDialog } from '../components'
import {
    User, Phone, Mail, MapPin, Briefcase, ShieldCheck, Pencil, Contact, Star,
    Mars, Venus,
    ChevronLeft, BedDouble, Stethoscope, Pill, FlaskConical, Plus, Trash2, Eye,
    Download, FileText, Upload,
} from 'lucide-vue-next'
import { MedicalDocumentsService, PatientDossierService, PatientMedicalInfoService, PatientsService, VisitsService } from '@/services'
import { useMedicalInfos } from '@/composables'
import { MARITAL_STATUS_LABELS, PermissionEnum, VISIT_STATUS_LABELS, type Patients, type PatientMedicalInfoValue } from '@/types'
import { useAuthStore } from '@/stores'
import { toast } from 'vue-sonner'
import { formatDate } from '@/lib/utils'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const patient = ref<Patients | null>(null)
const loading = ref(true)
const activeTab = ref('info-contact')

const summary = ref({ visits_count: 0, consultations_count: 0, prescriptions_count: 0, laboratory_results_count: 0 })

const visits = ref<any[]>([])
const visitsLoading = ref(false)
const visitsLoaded = ref(false)

const consultations = ref<any[]>([])
const consultationsLoading = ref(false)
const consultationsLoaded = ref(false)
const documents = ref<any[]>([])
const documentsLoading = ref(false)
const documentsLoaded = ref(false)
const documentDialogOpen = ref(false)
const uploadingDocument = ref(false)
const documentFile = ref<File | null>(null)
const documentForm = ref({ title: '', document_type: 'external_result' })

const { activeMedicalInfos, fetchActiveMedicalInfos } = useMedicalInfos()
const medicalInfoValues = ref<PatientMedicalInfoValue[]>([])
const medicalInfosLoading = ref(false)
const medicalInfosLoaded = ref(false)
const medicalInfoDialogOpen = ref(false)
const newMedicalInfo = ref({ medical_info_id: '', value: '', comment: '' })
const selectedMedicalInfo = computed(() => activeMedicalInfos.value.find(
    (item) => item.id === Number(newMedicalInfo.value.medical_info_id),
))

function formatAgeFromBirthDate(birthDate: string | Date): string {
    const today = new Date()
    const birth = new Date(birthDate)

    if (Number.isNaN(birth.getTime()) || birth > today) {
        return 'Âge inconnu'
    }

    let years = today.getFullYear() - birth.getFullYear()
    let months = today.getMonth() - birth.getMonth()

    if (today.getDate() < birth.getDate()) {
        months -= 1
    }

    if (months < 0) {
        years -= 1
        months += 12
    }

    if (years < 0) {
        return 'Âge inconnu'
    }

    if (years === 0) {
        return `${months} mois`
    }

    return `${years} ans et ${months} mois`
}

const ageLabel = computed(() => {
    if (!patient.value) return '—'
    if (patient.value.uncertain_birth_date) {
        return patient.value.estimated_age ? `Âgé de ${patient.value.estimated_age} ans` : 'Âge inconnu'
    }

    return patient.value.birth_date
        ? `Né le ${formatDate(patient.value.birth_date)} (${formatAgeFromBirthDate(patient.value.birth_date)})`
        : 'Date de naissance inconnue'
})

async function loadSummary() {
    if (!patient.value) return
    try { summary.value = await PatientDossierService.getSummary(patient.value.id) }
    catch { /* les compteurs restent a zero en cas d'echec silencieux */ }
}

async function loadVisits() {
    if (!patient.value) return
    visitsLoading.value = true
    try {
        const response = await VisitsService.getAll({ patient_id: patient.value.id, page: 1, per_page: 20 })
        visits.value = response.data
        visitsLoaded.value = true
    } catch { toast.error('Impossible de charger les visites.') }
    finally { visitsLoading.value = false }
}

async function loadConsultations() {
    if (!patient.value) return
    consultationsLoading.value = true
    try {
        const response = await PatientDossierService.getConsultations(patient.value.id, { per_page: 20 })
        consultations.value = response.data
        consultationsLoaded.value = true
    } catch { toast.error('Impossible de charger les consultations.') }
    finally { consultationsLoading.value = false }
}

async function loadMedicalInfoValues() {
    if (!patient.value) return
    medicalInfosLoading.value = true
    try {
        medicalInfoValues.value = await PatientMedicalInfoService.getValues(patient.value.id)
        medicalInfosLoaded.value = true
    } catch { toast.error('Impossible de charger les informations médicales.') }
    finally { medicalInfosLoading.value = false }
}

async function loadDocuments() {
    if (!patient.value) return
    documentsLoading.value = true
    try { documents.value = await MedicalDocumentsService.getAll(patient.value.id); documentsLoaded.value = true }
    catch { toast.error('Impossible de charger les documents médicaux.') }
    finally { documentsLoading.value = false }
}

function openDocumentDialog() {
    documentFile.value = null
    documentForm.value = { title: '', document_type: 'external_result' }
    documentDialogOpen.value = true
}

function selectDocumentFile(event: Event) {
    documentFile.value = (event.target as HTMLInputElement).files?.[0] ?? null
}

async function uploadDocument() {
    if (!patient.value || !documentFile.value) { toast.error('Sélectionnez un fichier PDF ou image.'); return }
    uploadingDocument.value = true
    try {
        await MedicalDocumentsService.upload(patient.value.id, { file: documentFile.value, ...documentForm.value })
        documentDialogOpen.value = false
        await loadDocuments()
        toast.success('Document médical ajouté au dossier.')
    } catch (requestError: any) { toast.error(requestError?.message ?? 'Impossible d’ajouter le document médical.') }
    finally { uploadingDocument.value = false }
}

function openMedicalInfoDialog() {
    newMedicalInfo.value = { medical_info_id: '', value: '', comment: '' }
    medicalInfoDialogOpen.value = true
}

async function saveMedicalInfo() {
    if (!patient.value || !newMedicalInfo.value.medical_info_id || newMedicalInfo.value.value === '') {
        toast.error('Choisissez une information médicale et saisissez sa valeur.')
        return
    }
    const value = selectedMedicalInfo.value?.type === 'boolean'
        ? newMedicalInfo.value.value === 'true'
        : newMedicalInfo.value.value
    try {
        await PatientMedicalInfoService.saveValue(patient.value.id, Number(newMedicalInfo.value.medical_info_id), {
            value,
            comment: newMedicalInfo.value.comment || null,
        })
        medicalInfoDialogOpen.value = false
        toast.success('Information médicale enregistrée.')
        await loadMedicalInfoValues()
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible d’enregistrer cette information médicale.')
    }
}

async function removeMedicalInfo(medicalInfoId: number) {
    if (!patient.value) return
    try {
        await PatientMedicalInfoService.deleteValue(patient.value.id, medicalInfoId)
        medicalInfoValues.value = medicalInfoValues.value.filter((item) => item.medical_info_id !== medicalInfoId)
        toast.success('Information médicale retirée.')
    } catch { toast.error('Impossible de retirer cette information médicale.') }
}

function goToVisit(visitId: number) { router.push({ name: 'admin.visits.view', params: { id: visitId } }) }

function goToConsultation(consultation: any) {
    const targetOrderItemId = consultation.order_item_id ?? consultation.order_item?.id
    if (!targetOrderItemId) {
        toast.error('Consultation introuvable.')
        return
    }

    router.push({ name: 'admin.consultations.execute', params: { orderItemId: targetOrderItemId } })
}

watch(activeTab, (tab) => {
    if (tab === 'visites' && !visitsLoaded.value) loadVisits()
    if (tab === 'consultations' && !consultationsLoaded.value) loadConsultations()
    if (tab === 'medical' && !medicalInfosLoaded.value) loadMedicalInfoValues()
    if (tab === 'others' && !documentsLoaded.value) loadDocuments()
})

async function loadPatient() {
    loading.value = true
    try {
        patient.value = await PatientsService.getById(Number(route.params.id))
        await loadSummary()
    } catch {
        toast.error('Patient introuvable.')
        router.push({ name: 'admin.patients' })
    } finally {
        loading.value = false
    }
}

function goEdit() {
    if (patient.value) router.push({ name: 'admin.patients.edit', params: { id: patient.value.id } })
}

onMounted(() => {
    loadPatient()
    fetchActiveMedicalInfos()
})
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Patient'" :back="{ name: 'admin.patients' }">
        <template #actions>
            <NewEncounterDialog v-if="patient && auth.can(PermissionEnum.CREATE_CONSULTATIONS)" module-type="consultation" trigger-label="Consultation" :patient-id="patient.id" :patient-name="patient.full_name" @created="({ orderItemId }) => router.push({ name: 'admin.consultations.execute', params: { orderItemId } })" />
            <NewEncounterDialog v-if="patient && auth.can(PermissionEnum.CREATE_CARE)" module-type="care" trigger-label="Soin" :patient-id="patient.id" :patient-name="patient.full_name" @created="({ orderItemId }) => router.push({ name: 'admin.care.execute', params: { orderItemId } })" />
            <Button v-if="auth.can(PermissionEnum.VIEW_PATIENTS)" variant="outline" class="gap-2" @click="router.push({ name: 'admin.patients' })">
                <ChevronLeft class="w-4 h-4" /> Retour à la liste
            </Button>
            <Button v-if="auth.can(PermissionEnum.UPDATE_PATIENTS)" class="gap-2 bg-teal-600 hover:bg-teal-700 text-white" @click="goEdit">
                <Pencil class="w-4 h-4" /> Modifier
            </Button>
        </template>

        <div v-if="loading" class="text-center py-12 text-muted-foreground">Chargement...</div>

        <div v-else-if="patient" class="space-y-5 mx-auto">
            <div class="relative overflow-hidden rounded-2xl border bg-card">
                <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40"></div>
                <div class="px-6 pb-6 -mt-8">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                        <div class="flex items-end gap-4 min-w-0">
                            <div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center shrink-0">
                                <span class="text-lg font-bold text-primary uppercase">{{ patient.initials }}</span>
                            </div>
                            <div class="pb-1 min-w-0">
                                <h2 class="text-lg font-bold truncate">{{ patient.full_name }}</h2>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    <code class="text-xs bg-background px-2 py-0.5 rounded font-mono text-muted-foreground">
                                        {{ patient.reference }}
                                    </code>
                                    <span v-if="patient.gender"
                                        class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded-full font-medium"
                                        :class="patient.gender === 'male' ? 'bg-blue-50 text-blue-600' : 'bg-pink-50 text-pink-600'">
                                        <Mars v-if="patient.gender === 'male'" class="w-3 h-3" />
                                        <Venus v-else class="w-3 h-3" />
                                        {{ patient.gender === 'male' ? 'Homme' : 'Femme' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <p class="text-sm text-muted-foreground sm:text-right">{{ ageLabel }}</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-2xl border bg-card p-4">
                    <BedDouble class="w-4 h-4 text-slate-500 mb-2" />
                    <p class="text-2xl font-bold">{{ summary.visits_count }}</p>
                    <p class="text-xs text-muted-foreground">Admissions</p>
                </div>
                <div class="rounded-2xl border bg-card p-4">
                    <Stethoscope class="w-4 h-4 text-sky-600 mb-2" />
                    <p class="text-2xl font-bold text-sky-600">{{ summary.consultations_count }}</p>
                    <p class="text-xs text-muted-foreground">Consultations</p>
                </div>
                <div class="rounded-2xl border bg-card p-4">
                    <Pill class="w-4 h-4 text-violet-600 mb-2" />
                    <p class="text-2xl font-bold text-violet-600">{{ summary.prescriptions_count }}</p>
                    <p class="text-xs text-muted-foreground">Prescriptions</p>
                </div>
                <div class="rounded-2xl border bg-card p-4">
                    <FlaskConical class="w-4 h-4 text-emerald-600 mb-2" />
                    <p class="text-2xl font-bold text-emerald-600">{{ summary.laboratory_results_count }}</p>
                    <p class="text-xs text-muted-foreground">Analyses</p>
                </div>
            </div>

            <Tabs v-model="activeTab" class="w-full">
                <TabsList class="h-10 w-full justify-start overflow-x-auto">
                    <TabsTrigger value="info-contact" class="cursor-pointer">Infos & Contact</TabsTrigger>
                    <TabsTrigger value="medical" class="cursor-pointer">Infos médicales</TabsTrigger>
                    <TabsTrigger value="visites" class="cursor-pointer">Visites</TabsTrigger>
                    <TabsTrigger value="consultations" class="cursor-pointer">Consultations</TabsTrigger>
                    <TabsTrigger value="others" class="cursor-pointer">Autres</TabsTrigger>
                </TabsList>

                <TabsContent value="info-contact" class="mt-4 space-y-4">
                    <div class="rounded-2xl border bg-card p-6">
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Contact</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background text-primary flex items-center justify-center shrink-0">
                                    <Phone class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Téléphone</p>
                                    <p class="text-sm font-medium">{{ patient.phone || '—' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background text-primary flex items-center justify-center shrink-0">
                                    <Mail class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Email</p>
                                    <p class="text-sm font-medium truncate">{{ patient.email || '—' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 md:col-span-2">
                                <div class="w-8 h-8 rounded-lg bg-background text-primary flex items-center justify-center shrink-0">
                                    <MapPin class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Adresse</p>
                                    <p class="text-sm font-medium" :class="!patient.address ? 'italic text-muted-foreground' : ''">
                                        {{ patient.address || 'Aucune adresse' }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background flex items-center justify-center shrink-0">
                                    <Briefcase class="w-4 h-4 text-muted-foreground" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Profession</p>
                                    <p class="text-sm font-medium">{{ patient.profession || '—' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background flex items-center justify-center shrink-0">
                                    <User class="w-4 h-4 text-muted-foreground" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Situation matrimoniale</p>
                                    <p class="text-sm font-medium">
                                        {{ patient.marital_status ? MARITAL_STATUS_LABELS[patient.marital_status] : '—' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="patient.emergency_contact_name" class="rounded-2xl border bg-card p-6">
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Contact d'urgence</h3>
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                                <Contact class="w-4 h-4" />
                            </div>
                            <div>
                                <p class="text-sm font-medium">{{ patient.emergency_contact_name }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ patient.emergency_contact_relationship || 'Lien non précisé' }} — {{
                                        patient.emergency_contact_phone || 'Téléphone non renseigné' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </TabsContent>

                <TabsContent value="medical" class="mt-4">
                    <div class="rounded-2xl border bg-card p-6">
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Informations médicales</h3>
                            <Button v-if="auth.can(PermissionEnum.UPDATE_PATIENTS)" variant="outline" size="sm" class="gap-2" @click="openMedicalInfoDialog"><Plus class="w-4 h-4" /> Ajouter</Button>
                        </div>

                        <div v-if="medicalInfosLoading" class="text-sm text-muted-foreground py-4">Chargement...</div>

                        <div v-else-if="medicalInfoValues.length" class="space-y-2">
                            <div v-for="item in medicalInfoValues" :key="item.id" class="flex items-center justify-between gap-3 rounded-lg bg-muted/40 p-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium">{{ item.medical_info?.label ?? 'Information médicale' }}</p>
                                    <p class="text-sm text-muted-foreground">{{ Array.isArray(item.value) ? item.value.join(', ') : String(item.value ?? '—') }}</p>
                                    <p v-if="item.comment" class="text-xs text-muted-foreground mt-0.5">{{ item.comment }}</p>
                                </div>
                                <Button v-if="auth.can(PermissionEnum.UPDATE_PATIENTS)" variant="ghost" size="icon" title="Retirer" @click="removeMedicalInfo(item.medical_info_id)"><Trash2 class="w-4 h-4" /></Button>
                            </div>
                        </div>

                        <div v-else class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center">
                            Aucune information médicale renseignée pour ce patient.
                        </div>
                    </div>
                </TabsContent>

                <TabsContent value="visites" class="mt-4">
                    <div class="rounded-2xl border bg-card p-6">
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Visites</h3>

                        <div v-if="visitsLoading" class="text-sm text-muted-foreground py-4">Chargement de l'historique...</div>

                        <div v-else-if="visits.length" class="rounded-xl border overflow-hidden">
                            <Table>
                                <TableHeader>
                                    <TableRow class="bg-background/20 hover:bg-background/20">
                                        <TableHead class="text-xs">Date</TableHead>
                                        <TableHead class="text-xs">Référence</TableHead>
                                        <TableHead class="text-xs">Statut</TableHead>
                                        <TableHead class="text-xs"></TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="visit in visits" :key="visit.id" class="cursor-pointer" @click="goToVisit(visit.id)">
                                        <TableCell class="text-sm">{{ formatDate(visit.arrival_at ?? visit.created_at, true) }}</TableCell>
                                        <TableCell class="text-sm font-mono text-xs text-muted-foreground">{{ visit.reference }}</TableCell>
                                        <TableCell class="text-sm">
                                            <Badge variant="outline">{{ VISIT_STATUS_LABELS[visit.status as keyof typeof VISIT_STATUS_LABELS] ?? visit.status }}</Badge>
                                        </TableCell>
                                        <TableCell><Button variant="ghost" size="icon" title="Voir" @click.stop="goToVisit(visit.id)"><Eye class="w-4 h-4" /></Button></TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>

                        <div v-else class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center">
                            Aucune visite disponible pour ce patient.
                        </div>
                    </div>
                </TabsContent>

                <TabsContent value="consultations" class="mt-4">
                    <div class="rounded-2xl border bg-card p-6">
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Consultations</h3>

                        <div v-if="consultationsLoading" class="text-sm text-muted-foreground py-4">Chargement...</div>

                        <div v-else-if="consultations.length" class="space-y-2">
                            <div v-for="consultation in consultations" :key="consultation.id" class="flex items-center justify-between gap-3 rounded-lg bg-muted/40 p-3 cursor-pointer" @click="goToConsultation(consultation)">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium truncate">{{ consultation.diagnostic || 'Diagnostic non renseigné' }}</p>
                                </div>
                                <Button variant="ghost" size="icon" title="Voir la consultation" @click.stop="goToConsultation(consultation)"><Eye class="w-4 h-4" /></Button>
                            </div>
                        </div>

                        <div v-else class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center">
                            Aucune consultation disponible pour ce patient.
                        </div>
                        </div>
                </TabsContent>

                <TabsContent value="others" class="mt-4">
                    <div class="rounded-2xl border bg-card p-6">
                        <div class="mb-4 flex items-center justify-between gap-3"><h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Documents médicaux</h3><Button v-if="auth.can(PermissionEnum.UPDATE_PATIENTS)" variant="outline" size="sm" class="gap-2" @click="openDocumentDialog"><Upload class="h-4 w-4" /> Ajouter</Button></div>

                        <div v-if="documentsLoading" class="py-6 text-sm text-muted-foreground">Chargement des documents...</div>
                        <div v-else-if="documents.length" class="space-y-2"><div v-for="item in documents" :key="item.id" class="flex items-center justify-between gap-3 rounded-lg border p-3"><div class="flex min-w-0 items-center gap-3"><FileText class="h-4 w-4 shrink-0 text-primary" /><div class="min-w-0"><p class="truncate text-sm font-medium">{{ item.title }}</p><p class="text-xs text-muted-foreground">{{ item.document_type }} · {{ formatDate(item.created_at, true) }}</p></div></div><Button variant="ghost" size="icon" title="Télécharger" @click="MedicalDocumentsService.download(item)"><Download class="h-4 w-4" /></Button></div></div>
                        <div v-else class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center">Aucun document médical dans ce dossier.</div>

                        <div class="mt-6 border-t pt-5">
                            <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Assurances</h3>

                        <div v-if="patient.insurances?.length" class="space-y-3">
                            <div v-for="insurance in patient.insurances" :key="insurance.id"
                                class="flex items-start justify-between gap-3 rounded-xl border p-4"
                                :class="insurance.is_primary ? 'border-border bg-background' : ''">
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-white border flex items-center justify-center shrink-0 mt-0.5">
                                        <ShieldCheck class="w-4 h-4 text-muted-foreground" />
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <p class="text-sm font-semibold">{{ insurance.insurance_name }}</p>
                                            <span v-if="insurance.is_primary"
                                                class="inline-flex items-center gap-1 text-xs bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300 px-2 py-0.5 rounded-full font-semibold">
                                                <Star class="w-3 h-3" /> Principale
                                            </span>
                                            <span class="text-xs px-2 py-0.5 rounded-full font-medium"
                                                :class="insurance.is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950' : 'bg-background text-muted-foreground'">
                                                {{ insurance.is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-muted-foreground mt-1">
                                            N° {{ insurance.reference }}
                                        </p>
                                        <p v-if="insurance.valid_from || insurance.valid_until"
                                            class="text-xs text-muted-foreground mt-0.5">
                                            {{ insurance.valid_from ? formatDate(insurance.valid_from) : '…' }}
                                            →
                                            {{ insurance.valid_until ? formatDate(insurance.valid_until) : 'Sans échéance' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center">
                            Aucune assurance renseignée pour ce patient.
                        </div>
                        </div>
                    </div>
                </TabsContent>
            </Tabs>
        </div>

        <Dialog v-model:open="medicalInfoDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Ajouter une information médicale</DialogTitle>
                    <DialogDescription>Antécédents, allergies et données pertinentes rattachées au patient.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4">
                    <Field>
                        <FieldLabel>Information</FieldLabel>
                        <Select v-model="newMedicalInfo.medical_info_id">
                            <SelectTrigger><SelectValue placeholder="Choisir une information" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="info in activeMedicalInfos" :key="info.id" :value="String(info.id)">{{ info.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                    <Field v-if="selectedMedicalInfo">
                        <FieldLabel>Valeur</FieldLabel>
                        <Textarea v-if="selectedMedicalInfo.type === 'long_text'" v-model="newMedicalInfo.value" rows="4" />
                        <Select v-else-if="selectedMedicalInfo.type === 'select'" v-model="newMedicalInfo.value">
                            <SelectTrigger><SelectValue placeholder="Choisir une valeur" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="option in selectedMedicalInfo.options" :key="option" :value="option">{{ option }}</SelectItem>
                            </SelectContent>
                        </Select>
                        <label v-else-if="selectedMedicalInfo.type === 'boolean'" class="flex items-center gap-2 text-sm">
                            <Switch :model-value="newMedicalInfo.value === 'true'" @update:model-value="(checked) => (newMedicalInfo.value = checked ? 'true' : 'false')" /> Oui
                        </label>
                        <Input v-else v-model="newMedicalInfo.value" :type="selectedMedicalInfo.type === 'number' ? 'number' : selectedMedicalInfo.type === 'date' ? 'date' : 'text'" />
                    </Field>
                    <Field>
                        <FieldLabel>Commentaire</FieldLabel>
                        <Textarea v-model="newMedicalInfo.comment" rows="3" />
                    </Field>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="medicalInfoDialogOpen = false">Annuler</Button>
                    <Button @click="saveMedicalInfo">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
        <Dialog v-model:open="documentDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader><DialogTitle>Ajouter un document médical</DialogTitle></DialogHeader>
                <div class="space-y-4">
                    <Field><FieldLabel>Fichier PDF ou image</FieldLabel><Input type="file" accept="application/pdf,image/jpeg,image/png,image/webp" @change="selectDocumentFile" /></Field>
                    <Field><FieldLabel>Titre</FieldLabel><Input v-model="documentForm.title" placeholder="Ex : Compte-rendu externe" /></Field>
                    <Field><FieldLabel>Type de document</FieldLabel><Select v-model="documentForm.document_type"><SelectTrigger><SelectValue /></SelectTrigger><SelectContent><SelectItem value="clinical_note">Note clinique</SelectItem><SelectItem value="prescription">Prescription</SelectItem><SelectItem value="consent">Consentement</SelectItem><SelectItem value="external_result">Résultat externe</SelectItem><SelectItem value="discharge_summary">Résumé de sortie</SelectItem><SelectItem value="other">Autre</SelectItem></SelectContent></Select></Field>
                </div>
                <DialogFooter><Button variant="outline" @click="documentDialogOpen = false">Annuler</Button><Button :disabled="uploadingDocument" @click="uploadDocument">{{ uploadingDocument ? 'Ajout...' : 'Ajouter' }}</Button></DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>