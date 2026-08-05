<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
    Button,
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
} from '@/components'
import { AdminWrapper } from '../components'
import {
    User, Phone, Mail, MapPin, Briefcase, ShieldCheck, Pencil, Contact, Star,
    Mars, Venus,
} from 'lucide-vue-next'
import { PatientsService } from '@/services'
import { usePatientFlow } from '@/composables'
import { MARITAL_STATUS_LABELS, PermissionEnum, VISIT_V2_STATUS_LABELS, type Patients } from '@/types'
import { useAuthStore } from '@/stores'
import { toast } from 'vue-sonner'
import { formatDate } from '@/lib/utils'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const patient = ref<Patients | null>(null)
const loading = ref(true)
const visitsLoading = ref(false)
const activeTab = ref('info-contact')

const { visits: patientVisits, fetchVisits } = usePatientFlow()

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

async function loadPatient() {
    loading.value = true
    try {
        patient.value = await PatientsService.getById(Number(route.params.id))
        visitsLoading.value = true
        await fetchVisits({ page: 1, per_page: 10, patient_id: patient.value.id, status: '' })
    } catch {
        toast.error('Patient introuvable.')
        router.push({ name: 'admin.patients' })
    } finally {
        visitsLoading.value = false
        loading.value = false
    }
}

function goEdit() {
    if (patient.value) router.push({ name: 'admin.patients.edit', params: { id: patient.value.id } })
}

onMounted(loadPatient)
</script>

<template>
    <AdminWrapper :title="patient?.full_name ?? 'Patient'" :back="{ name: 'admin.patients' }">
        <template #actions>
            <Button v-if="auth.can(PermissionEnum.UPDATE_PATIENTS)" class="gap-2" @click="goEdit">
                <Pencil class="w-4 h-4" /> Modifier
            </Button>
        </template>

        <div v-if="loading" class="text-center py-12 text-muted-foreground">Chargement...</div>

        <div v-else-if="patient" class="space-y-6 mx-auto">
            <!-- En-tête identité -->
            <div class="rounded-2xl border bg-card p-6 flex items-center gap-4">
                <div
                    class="w-16 h-16 rounded-2xl bg-primary/10 dark:bg-primary/90 flex items-center justify-center shrink-0">
                    <span class="text-xl font-bold text-primary dark:text-white">{{ patient.initials }}</span>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-lg font-bold truncate">{{ patient.full_name }}</h2>
                    <div class="flex items-center gap-3 mt-1 flex-wrap">
                        <code class="text-xs bg-muted px-2 py-0.5 rounded font-mono text-muted-foreground">
                    {{ patient.reference }}
                </code>
                        <span class="text-xs text-muted-foreground">{{ ageLabel }}</span>
                        <span v-if="patient.gender" class="text-xs text-muted-foreground capitalize">
                            <Mars v-if="patient.gender === 'male'" class="w-3 h-3 inline-block mr-1 text-blue-500" />
                            <Venus v-if="patient.gender === 'female'" class="w-3 h-3 inline-block mr-1 text-pink-500" />
                            <span :class="patient.gender === 'male' ? 'text-blue-500' : 'text-pink-500'">
                                {{ patient.gender === 'male' ? 'Homme' : 'Femme' }}
                            </span>
                        </span>
                    </div>
                </div>
            </div>

            <Tabs v-model="activeTab" class="w-full">
                <TabsList class="h-10 w-full justify-start overflow-x-auto">
                    <TabsTrigger value="info-contact" class="cursor-pointer">Infos & Contact</TabsTrigger>
                    <TabsTrigger value="medical" class="cursor-pointer">Infos médicales</TabsTrigger>
                    <TabsTrigger value="consultations" class="cursor-pointer">Visites</TabsTrigger>
                    <TabsTrigger value="others" class="cursor-pointer">Autres</TabsTrigger>
                </TabsList>

                <TabsContent value="info-contact" class="mt-4 space-y-6">
                    <div class="rounded-2xl border bg-card p-6">
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Contact</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex items-start gap-3">
                                <Phone class="w-4 h-4 mt-1 text-muted-foreground" />
                                <div>
                                    <p class="text-xs text-muted-foreground">Téléphone</p>
                                    <p class="text-sm font-semibold">{{ patient.phone || '—' }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <Mail class="w-4 h-4 mt-1 text-muted-foreground" />
                                <div>
                                    <p class="text-xs text-muted-foreground">Email</p>
                                    <p class="text-sm font-semibold">{{ patient.email || '—' }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3 md:col-span-2">
                                <MapPin class="w-4 h-4 mt-1 text-muted-foreground" />
                                <div>
                                    <p class="text-xs text-muted-foreground">Adresse</p>
                                    <p class="text-sm font-semibold"
                                        :class="!patient.address ? 'italic text-muted-foreground' : ''">
                                        {{ patient.address || 'Aucune adresse' }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <Briefcase class="w-4 h-4 mt-1 text-muted-foreground" />
                                <div>
                                    <p class="text-xs text-muted-foreground">Profession</p>
                                    <p class="text-sm font-semibold">{{ patient.profession || '—' }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <User class="w-4 h-4 mt-1 text-muted-foreground" />
                                <div>
                                    <p class="text-xs text-muted-foreground">Situation matrimoniale</p>
                                    <p class="text-sm font-semibold">
                                        {{ patient.marital_status ? MARITAL_STATUS_LABELS[patient.marital_status] : '—' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="patient.emergency_contact_name" class="rounded-2xl border bg-card p-6">
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Contact d'urgence
                        </h3>
                        <div class="flex items-start gap-3">
                            <Contact class="w-4 h-4 mt-1 text-muted-foreground" />
                            <div>
                                <p class="text-sm font-semibold">{{ patient.emergency_contact_name }}</p>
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
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Informations médicales</h3>
                        <div class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center">
                            Cette section sera alimentée lors de l'ajout du module médical.
                        </div>
                    </div>
                </TabsContent>

                <TabsContent value="consultations" class="mt-4">
                    <div class="rounded-2xl border bg-card p-6">
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Visites</h3>

                        <div v-if="visitsLoading" class="text-sm text-muted-foreground py-4">Chargement de l'historique...</div>

                        <div v-else-if="patientVisits.length" class="rounded-xl border overflow-hidden">
                            <Table>
                                <TableHeader>
                                    <TableRow class="bg-muted/20 hover:bg-muted/20">
                                        <TableHead class="text-xs">Date</TableHead>
                                        <TableHead class="text-xs">Référence</TableHead>
                                        <TableHead class="text-xs">Orders</TableHead>
                                        <TableHead class="text-xs">Statut</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="visit in patientVisits" :key="visit.id">
                                        <TableCell class="text-sm">{{ formatDate(visit.created_at, true) }}</TableCell>
                                        <TableCell class="text-sm">{{ visit.reference }}</TableCell>
                                        <TableCell class="text-sm">{{ visit.orders?.length ?? 0 }}</TableCell>
                                        <TableCell class="text-sm">{{ VISIT_V2_STATUS_LABELS[visit.status] }}</TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>

                        <div v-else
                            class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center">
                            Aucune visite disponible pour ce patient.
                        </div>
                    </div>
                </TabsContent>

                <TabsContent value="others" class="mt-4">
                    <div class="rounded-2xl border bg-card p-6">
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground mb-4">Assurances</h3>

                        <div v-if="patient.insurances?.length" class="space-y-3">
                            <div v-for="insurance in patient.insurances" :key="insurance.id"
                                class="flex items-start justify-between gap-3 rounded-xl border p-4">
                                <div class="flex items-start gap-3 min-w-0">
                                    <ShieldCheck class="w-4 h-4 mt-1 text-muted-foreground shrink-0" />
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <p class="text-sm font-semibold">{{ insurance.insurance_name }}</p>
                                            <span v-if="insurance.is_primary"
                                                class="inline-flex items-center gap-1 text-xs bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300 px-2 py-0.5 rounded-full font-semibold">
                                                <Star class="w-3 h-3" /> Principale
                                            </span>
                                            <span class="text-xs px-2 py-0.5 rounded-full font-medium"
                                                :class="insurance.is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950' : 'bg-muted text-muted-foreground'">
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

                        <div v-else
                            class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center">
                            Aucune assurance renseignée pour ce patient.
                        </div>
                    </div>
                </TabsContent>
            </Tabs>
        </div>
    </AdminWrapper>
</template>