<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import {
    ChevronLeft,
    Pencil,
    FlaskConical,
    Layers,
    Route as RouteIcon,
    Tag,
    Beaker,
    Package,
    ShieldCheck,
    Pill,
} from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { MedicationsService } from '@/services'
import { useAuthStore } from '@/stores'
import { PermissionEnum, type Medications } from '@/types'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const medication = ref<Medications | null>(null)
const loading = ref(true)

const formatCfa = (value: number | string | null | undefined) =>
    value === null || value === undefined
        ? '—'
        : `${new Intl.NumberFormat('fr-FR').format(Number(value))} FCFA`

const formatCoverage = (type: 'percentage' | 'fixed_amount' | null, value: number | null) => {
    if (value === null || value === undefined || type === null) return '—'
    return type === 'percentage' ? `${value}%` : formatCfa(value)
}

const coverageLabel = (type: 'percentage' | 'fixed_amount' | null) => {
    if (type === 'percentage') return 'Pourcentage'
    if (type === 'fixed_amount') return 'Montant fixe'
    return 'Non renseignée'
}

const formatPackagingQuantity = (quantity: number | string, unit: string | null | undefined) => {
    const value = Number(quantity)
    const isSingular = value === 1
    const labels: Record<string, [string, string]> = {
        comprime: ['comprimé', 'comprimés'],
        gellule: ['gélule', 'gélules'],
        ampoule: ['ampoule', 'ampoules'],
        flacon: ['flacon', 'flacons'],
        sachet: ['sachet', 'sachets'],
        suppositoire: ['suppositoire', 'suppositoires'],
        unite: ['unité', 'unités'],
        ml: ['ml', 'ml'],
        g: ['g', 'g'],
        mg: ['mg', 'mg'],
        autre: ['unité', 'unités'],
    }
    const [singular, plural] = labels[unit ?? 'unite'] ?? [unit ?? 'unité', unit ?? 'unités']

    return `${quantity} ${isSingular ? singular : plural}`
}

async function load() {
    loading.value = true
    try {
        medication.value = await MedicationsService.getById(Number(route.params.id))
    } catch {
        toast.error('Médicament introuvable.')
        router.push({ name: 'admin.medications' })
    } finally {
        loading.value = false
    }
}

onMounted(load)
</script>

<template>
    <AdminWrapper title="Fiche Médicament">
        <template #actions>
            <Button
                v-if="auth.can(PermissionEnum.VIEW_MEDICATIONS)"
                variant="outline"
                class="gap-2"
                @click="router.push({ name: 'admin.medications' })"
            >
                <ChevronLeft class="w-4 h-4" /> Retour à la liste
            </Button>
            <Button
                v-if="medication && auth.can(PermissionEnum.UPDATE_MEDICATIONS)"
                class="gap-2 bg-teal-600 hover:bg-primary text-white"
                @click="router.push({ name: 'admin.medications.edit', params: { id: medication.id } })"
            >
                <Pencil class="w-4 h-4" /> Modifier
            </Button>
        </template>

        <div v-if="loading" class="rounded-xl border p-6 text-sm text-muted-foreground">Chargement...</div>

        <template v-else-if="medication">
            <div class="relative overflow-hidden rounded-2xl border bg-card mb-5">
                <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40"></div>
                <div class="px-6 pb-6 -mt-8">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                        <div class="flex items-end gap-4">
                            <div
                                class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center text-primary shrink-0"
                            >
                                <Pill class="w-7 h-7" />
                            </div>
                            <div class="pb-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h2 class="text-xl font-bold">
                                        {{ medication.brand?.name || 'Marque non renseignée' }}
                                    </h2>
                                    <span
                                        class="w-1.5 h-1.5 rounded-full"
                                        :class="medication.is_active ? 'bg-emerald-500' : 'bg-rose-500'"
                                    ></span>
                                    <span
                                        class="text-xs font-medium"
                                        :class="medication.is_active ? 'text-emerald-700' : 'text-rose-700'"
                                    >
                                        {{ medication.is_active ? 'Actif' : 'Inactif' }}
                                    </span>
                                </div>
                                <p class="text-sm text-muted-foreground">
                                    {{ medication.dci?.name || 'DCI non renseignée' }} · {{ medication.dose || '—' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="lg:col-span-1 space-y-4">
                    <div class="rounded-2xl border bg-card p-4">
                        <p class="text-xs font-semibold text-muted-foreground uppercase tracking-wide mb-3">
                            Caractéristiques
                        </p>
                        <div class="space-y-3">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-8 h-8 rounded-lg bg-background text-primary flex items-center justify-center shrink-0"
                                >
                                    <FlaskConical class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">DCI</p>
                                    <p class="text-sm font-medium truncate">{{ medication.dci?.name || '—' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-8 h-8 rounded-lg bg-background text-primary flex items-center justify-center shrink-0"
                                >
                                    <Layers class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Forme</p>
                                    <p class="text-sm font-medium">{{ medication.form?.name || '—' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-8 h-8 rounded-lg bg-background text-primary flex items-center justify-center shrink-0"
                                >
                                    <RouteIcon class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Voie d'administration</p>
                                    <p class="text-sm font-medium">{{ medication.route?.name || '—' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border bg-card p-4">
                        <p class="text-xs font-semibold text-muted-foreground uppercase tracking-wide mb-3">
                            Informations
                        </p>
                        <div class="space-y-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background flex items-center justify-center shrink-0">
                                    <Tag class="w-4 h-4 text-muted-foreground" />
                                </div>
                                <div>
                                    <p class="text-xs text-muted-foreground">Marque</p>
                                    <p class="text-sm font-medium">{{ medication.brand?.name || '—' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background flex items-center justify-center shrink-0">
                                    <Beaker class="w-4 h-4 text-muted-foreground" />
                                </div>
                                <div>
                                    <p class="text-xs text-muted-foreground">Dosage</p>
                                    <p class="text-sm font-medium">{{ medication.dose || '—' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-2 space-y-4">
                    <div class="rounded-2xl border bg-card p-5">
                        <div class="flex items-center gap-2 mb-3">
                            <Package class="w-4 h-4 text-primary" />
                            <p class="text-sm font-semibold">Conditionnements et tarifs</p>
                        </div>

                        <div v-if="!medication.packagings?.length" class="text-sm text-muted-foreground">
                            Aucun conditionnement.
                        </div>

                        <div v-else class="space-y-3">
                            <div
                                v-for="packaging in medication.packagings"
                                :key="packaging.id"
                                class="rounded-xl border p-3"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium">{{ packaging.name }}</span>
                                    <span class="text-xs text-muted-foreground">
                                        {{ formatPackagingQuantity(packaging.quantity, packaging.unit) }}
                                    </span>
                                </div>

                                <div
                                    v-if="!packaging.prices?.length"
                                    class="text-sm italic text-muted-foreground mt-2"
                                >
                                    Aucun tarif renseigné.
                                </div>

                                <div
                                    v-for="price in packaging.prices"
                                    :key="price.id"
                                    class="mt-3 rounded-xl border p-3"
                                    :class="!price.insurance_id ? 'border-border bg-primary/10' : 'bg-background/50'"
                                >
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <ShieldCheck
                                                v-if="price.insurance_id"
                                                class="w-3.5 h-3.5 text-muted-foreground shrink-0"
                                            />
                                            <div class="min-w-0">
                                                <p class="text-sm font-semibold truncate">
                                                    {{
                                                        price.insurance_id
                                                            ? price.insurance?.name || `Assurance #${price.insurance_id}`
                                                            : 'Prix standard'
                                                    }}
                                                </p>
                                                <p v-if="price.insurance?.code" class="text-xs text-muted-foreground">
                                                    Code: {{ price.insurance.code }}
                                                </p>
                                            </div>
                                        </div>
                                        <p class="text-sm font-semibold text-primary shrink-0">
                                            {{ formatCfa(price.price) }}
                                        </p>
                                    </div>

                                    <dl v-if="price.insurance_id" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                                        <div>
                                            <dt class="text-xs text-muted-foreground">Prix</dt>
                                            <dd class="font-medium">{{ formatCfa(price.price) }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-muted-foreground">PBR</dt>
                                            <dd class="font-medium">{{ formatCfa(price.pbr) }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-muted-foreground">Couverture</dt>
                                            <dd class="font-medium">
                                                {{ coverageLabel(price.coverage_type) }}
                                                <span v-if="price.coverage_type">
                                                    · {{ formatCoverage(price.coverage_type, price.coverage_value) }}
                                                </span>
                                            </dd>
                                        </div>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </AdminWrapper>
</template>