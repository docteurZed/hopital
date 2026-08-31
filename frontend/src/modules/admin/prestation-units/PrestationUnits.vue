<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import {
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Field,
    FieldError,
    FieldLabel,
    Input,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Spinner,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import {
    Layers,
    Pencil,
    Save,
    Search,
    Trash,
    Wallet,
    Plus,
    CreditCard,
    AlertTriangle,
    Banknote,
} from 'lucide-vue-next'
import { usePrestationUnits, useInsurances } from '@/composables'
import {
    type PrestationUnits as PrestationRecord,
    type PrestationUnitPrice,
    type PriceContext,
    type CoverageType,
    PRICE_CONTEXT_LABELS,
    COVERAGE_TYPE_LABELS,
    PermissionEnum,
} from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'

const auth = useAuthStore()

const {
    prestationUnits,
    loading,
    fetchPrestationUnits,
    updateValidity,
    addPrice,
    updatePrice,
    deletePrice,
    meta,
    stats,
    query,
} = usePrestationUnits()

const { insurances, fetchInsurances } = useInsurances()
const activeInsurances = computed(() => insurances.value.filter((i) => i.is_active))

const contextOptions = Object.entries(PRICE_CONTEXT_LABELS).map(([value, label]) => ({
    value,
    label,
}))
const coverageTypeOptions = Object.entries(COVERAGE_TYPE_LABELS).map(([value, label]) => ({
    value,
    label,
}))

// ------- Table state -------
const tableSearch = ref('')

// ------- Manage dialog (validité + tarifs) -------
const manageDialogOpen = ref(false)
const selectedPrestation = ref<PrestationRecord | null>(null)
const validityDraft = ref<number | 0>(0)
const savingValidity = ref(false)

// ------- Price form dialog -------
const priceDialogOpen = ref(false)
const priceDialogMode = ref<'create' | 'edit'>('create')
const selectedPrice = ref<PrestationUnitPrice | null>(null)
const savingPrice = ref(false)

const priceForm = ref<{
    insurance_id: number | null
    context: PriceContext
    price: number | undefined
    pbr: number | undefined
    coverage_type: CoverageType
    coverage_value: number | undefined
}>(defaultPriceForm())
const priceFormErrors = ref<Record<string, string>>({})

// ------- Delete price confirm -------
const deletePriceDialogOpen = ref(false)
const priceToDelete = ref<PrestationUnitPrice | null>(null)
const deletingPrice = ref(false)

function defaultPriceForm() {
    return {
        insurance_id: null,
        context: 'unique' as PriceContext,
        price: undefined,
        pbr: undefined,
        coverage_type: null,
        coverage_value: undefined,
    }
}

const isInsuranceMode = computed(() => priceForm.value.insurance_id !== null)

watch(
    () => priceForm.value.insurance_id,
    (insuranceId) => {
        priceFormErrors.value = {}

        if (insuranceId === null) {
            priceForm.value.coverage_type = null
            priceForm.value.coverage_value = undefined
        }
    },
)

function submitSearch() {
    fetchPrestationUnits({ search: tableSearch.value.trim(), page: 1 })
}

function onSearchInput(value: string) {
    tableSearch.value = value
    if (value.trim() === '') fetchPrestationUnits({ search: '', page: 1 })
}

function openManage(prestation: PrestationRecord) {
    selectedPrestation.value = prestation
    validityDraft.value = prestation.validity
    manageDialogOpen.value = true
}

function closeManageDialog() {
    manageDialogOpen.value = false
    selectedPrestation.value = null
}

async function saveValidity() {
    if (!selectedPrestation.value) return

    savingValidity.value = true

    try {
        const updated = await updateValidity(selectedPrestation.value.id, {
            validity: validityDraft.value,
        })
        selectedPrestation.value = updated
        toast.success('Validité mise à jour.')
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        savingValidity.value = false
    }
}

function openAddPrice() {
    priceDialogMode.value = 'create'
    selectedPrice.value = null
    priceForm.value = defaultPriceForm()
    priceFormErrors.value = {}
    priceDialogOpen.value = true
}

function openEditPrice(price: PrestationUnitPrice) {
    priceDialogMode.value = 'edit'
    selectedPrice.value = price
    priceForm.value = {
        insurance_id: price.insurance_id,
        context: price.context,
        price: price.price,
        pbr: price.pbr ?? undefined,
        coverage_type: price.coverage_type,
        coverage_value: price.coverage_value ?? undefined,
    }
    priceFormErrors.value = {}
    priceDialogOpen.value = true
}

function closePriceDialog() {
    priceDialogOpen.value = false
    selectedPrice.value = null
}

function validatePriceForm() {
    priceFormErrors.value = {}

    if (isInsuranceMode.value) {
        if (priceForm.value.price === undefined || priceForm.value.price < 0) {
            priceFormErrors.value.price = 'Le prix public est obligatoire.'
        }
        if (!priceForm.value.coverage_type) {
            priceFormErrors.value.coverage_type = 'Le type de couverture est obligatoire.'
        }
        if (priceForm.value.coverage_value === undefined || priceForm.value.coverage_value < 0) {
            priceFormErrors.value.coverage_value = 'La valeur de couverture est obligatoire.'
        }
        if (
            priceForm.value.coverage_type === 'percentage' &&
            (priceForm.value.coverage_value ?? 0) > 100
        ) {
            priceFormErrors.value.coverage_value = 'Le pourcentage ne doit pas dépasser 100.'
        }
    } else {
        if (priceForm.value.price === undefined || priceForm.value.price < 0) {
            priceFormErrors.value.price = 'Le prix est obligatoire.'
        }
        if (!priceForm.value.context) {
            priceFormErrors.value.context = 'Le contexte est obligatoire.'
        }
    }

    return Object.keys(priceFormErrors.value).length === 0
}

async function submitPriceForm() {
    if (!selectedPrestation.value || savingPrice.value) return
    if (!validatePriceForm()) return

    const payload = {
        insurance_id: priceForm.value.insurance_id,
        context: priceForm.value.context,
        price: priceForm.value.price as number,
        pbr: priceForm.value.pbr ?? null,
        coverage_type: priceForm.value.coverage_type,
        coverage_value: priceForm.value.coverage_value ?? null,
    }

    savingPrice.value = true

    try {
        if (priceDialogMode.value === 'create') {
            const price = await addPrice(selectedPrestation.value.id, payload)
            selectedPrestation.value.prices = [...(selectedPrestation.value.prices ?? []), price]
            toast.success('Tarif ajouté.')

            await fetchPrestationUnits()
        } else if (selectedPrice.value) {
            const price = await updatePrice(
                selectedPrestation.value.id,
                selectedPrice.value.id,
                payload,
            )
            selectedPrestation.value.prices = (selectedPrestation.value.prices ?? []).map((p) =>
                p.id === price.id ? price : p,
            )
            toast.success('Tarif mis à jour.')
        }

        closePriceDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        savingPrice.value = false
    }
}

function openDeletePrice(price: PrestationUnitPrice) {
    priceToDelete.value = price
    deletePriceDialogOpen.value = true
}

async function confirmDeletePrice() {
    if (!selectedPrestation.value || !priceToDelete.value) return

    deletingPrice.value = true

    try {
        await deletePrice(selectedPrestation.value.id, priceToDelete.value.id)
        selectedPrestation.value.prices = (selectedPrestation.value.prices ?? []).filter(
            (p) => p.id !== priceToDelete.value?.id,
        )
        toast.success('Tarif supprimé.')
        deletePriceDialogOpen.value = false
        priceToDelete.value = null

        await fetchPrestationUnits()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deletingPrice.value = false
    }
}

function formatAmount(value: number | null) {
    if (value === null) return '—'
    return new Intl.NumberFormat('fr-FR').format(value) + ' F'
}

onMounted(async () => {
    tableSearch.value = query.value.search ?? ''
    await Promise.all([fetchPrestationUnits(), fetchInsurances({ per_page: 100 })])
})
</script>

<template>
    <AdminWrapper title="Prestations & tarifs">
        <template #actions>
            <AdminListToolbar
                :search="tableSearch"
                placeholder="Nom, unité, prestation..."
                :show-action="false"
                @update:search="onSearchInput"
                @search="submitSearch"
            />
        </template>

        <div
            v-if="!loading && stats.without_price > 0"
            class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 dark:border-amber-800 p-4 flex items-start gap-3"
        >
            <div
                class="w-10 h-10 shrink-0 rounded-xl bg-amber-100 dark:bg-amber-900 flex items-center justify-center"
            >
                <AlertTriangle class="w-5 h-5 text-amber-600 dark:text-amber-400" />
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                    {{ stats.without_price }} prestation{{
                        stats.without_price > 1 ? 's' : ''
                    }}
                    sans tarif renseigné
                </p>
                <p class="text-xs text-amber-800/80 dark:text-amber-300/80 mt-0.5">
                    Ces prestations ne peuvent pas être facturées tant qu'aucun tarif ne leur est
                    associé. Traitez-les en priorité.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1"
                >
                    <Banknote class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>

            <div
                class="rounded-2xl border border border-amber-300 dark:border-amber-800 bg-card p-4 flex flex-col gap-1"
            >
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1"
                >
                    <Banknote class="w-4 h-4 text-amber-600 dark:text-amber-400" />
                </div>
                <p class="text-2xl font-bold text-amber-900 dark:text-amber-200 leading-none">
                    {{ stats.without_price }}
                </p>
                <p class="text-xs text-amber-800/80 dark:text-amber-300/80">Sans tarif</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                            >Prestation</TableHead
                        >
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                            >Unité</TableHead
                        >
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                            >Validité</TableHead
                        >
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                            >Tarifs</TableHead
                        >
                        <TableHead
                            class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                            >Actions</TableHead
                        >
                    </TableRow>
                </TableHeader>

                <TableBody>
                    <template v-if="loading">
                        <TableRow
                            v-for="i in 8"
                            :key="i"
                            class="animate-pulse border-b border-border/50"
                        >
                            <TableCell v-for="col in 5" :key="col">
                                <div
                                    class="h-4 bg-muted rounded-full"
                                    :style="{ width: Math.random() * 40 + 40 + '%' }"
                                />
                            </TableCell>
                        </TableRow>
                    </template>

                    <template v-else>
                        <TableRow
                            v-for="row in prestationUnits"
                            :key="row.id"
                            class="group border-b border-border/50 transition-colors"
                            :class="
                                (row.prices?.length ?? 0) === 0
                                    ? 'bg-amber-50/60 dark:bg-amber-950/20 hover:bg-amber-50 dark:hover:bg-amber-950/30 border-l-2 border-l-amber-400'
                                    : 'hover:bg-muted/10'
                            "
                        >
                            <TableCell>
                                <p class="text-sm font-semibold">{{ row.prestation?.name }}</p>
                            </TableCell>

                            <TableCell>
                                <span class="text-sm text-muted-foreground">{{
                                    row.unit?.name
                                }}</span>
                            </TableCell>

                            <TableCell>
                                <span
                                    :class="
                                        row.validity === null ? 'italic text-muted-foreground' : ''
                                    "
                                >
                                    {{
                                        row.validity !== null
                                            ? `${row.validity} jours`
                                            : 'Non renseigné'
                                    }}
                                </span>
                            </TableCell>

                            <TableCell>
                                <span
                                    v-if="(row.prices?.length ?? 0) === 0"
                                    class="inline-flex items-center gap-1 text-xs bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300 px-2 py-0.5 rounded-full font-semibold"
                                >
                                    <AlertTriangle class="w-3 h-3" /> Aucun tarif
                                </span>
                                <span
                                    v-else
                                    class="text-xs bg-muted px-2 py-0.5 rounded-full font-medium"
                                >
                                    {{ row.prices?.length }} tarif{{
                                        (row.prices?.length ?? 0) > 1 ? 's' : ''
                                    }}
                                </span>
                            </TableCell>

                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button
                                        v-if="auth.can(PermissionEnum.UPDATE_PRESTATIONS)"
                                        :variant="
                                            (row.prices?.length ?? 0) === 0 ? 'outline' : 'ghost'
                                        "
                                        size="icon"
                                        class="h-8 w-8"
                                        :class="
                                            (row.prices?.length ?? 0) === 0
                                                ? 'border-amber-300 text-amber-700 hover:bg-amber-100'
                                                : ''
                                        "
                                        @click="openManage(row)"
                                        title="Gérer"
                                    >
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>

                        <TableRow v-if="prestationUnits.length === 0">
                            <TableCell :colspan="5" class="text-center py-4 text-muted-foreground">
                                <div class="flex flex-col items-center gap-2">
                                    <div
                                        class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center"
                                    >
                                        <Search class="w-6 h-6 opacity-30" />
                                    </div>
                                    <p class="text-muted-foreground">Aucun résultat disponible</p>
                                </div>
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination
            :total="meta?.total ?? 0"
            :current-page="meta?.current_page ?? 1"
            :last-page="meta?.last_page ?? 1"
            :per-page="meta?.per_page ?? 10"
            @page-change="(page) => fetchPrestationUnits({ page })"
            @per-page-change="(perPage) => fetchPrestationUnits({ per_page: perPage, page: 1 })"
        />
    </AdminWrapper>

    <!-- Dialog gestion : validité + tarifs -->
    <Dialog v-model:open="manageDialogOpen">
        <DialogContent class="sm:max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{ selectedPrestation?.prestation?.name }} —
                    {{ selectedPrestation?.unit?.name }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Modifiez la validité et gérez les tarifs de cette prestation pour cette unité.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-8">
                <!-- Validité -->
                <div class="rounded-xl border bg-card p-4 flex items-end gap-3">
                    <Field class="flex-1">
                        <FieldLabel>Validité (en jours)</FieldLabel>
                        <Input
                            type="number"
                            min="0"
                            v-model.number="validityDraft"
                            placeholder="Ex: 3"
                        />
                    </Field>
                    <Button class="gap-2" :disabled="savingValidity" @click="saveValidity">
                        <Spinner v-if="savingValidity" class="w-4 h-4 text-white" />
                        <Save v-else class="w-4 h-4" />
                        Enregistrer
                    </Button>
                </div>

                <!-- Tarifs -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <Wallet class="w-4 h-4 text-muted-foreground" />
                            <h3 class="text-sm font-semibold">Tarifs</h3>
                        </div>
                        <Button
                            v-if="auth.can(PermissionEnum.MANAGE_PRESTATION_PRICES)"
                            size="sm"
                            class="gap-1"
                            @click="openAddPrice"
                        >
                            <Plus class="w-4 h-4" /> Ajouter un tarif
                        </Button>
                    </div>

                    <div
                        v-if="selectedPrestation?.prices?.length"
                        class="rounded-xl border overflow-hidden"
                    >
                        <Table>
                            <TableHeader>
                                <TableRow class="bg-muted/20 hover:bg-muted/20">
                                    <TableHead class="text-xs">Assurance</TableHead>
                                    <TableHead class="text-xs">Contexte</TableHead>
                                    <TableHead class="text-xs">Prix</TableHead>
                                    <TableHead class="text-xs">PBR</TableHead>
                                    <TableHead class="text-xs">Couverture</TableHead>
                                    <TableHead class="text-xs">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody class="overflow-x-auto">
                                <TableRow
                                    v-for="price in selectedPrestation.prices"
                                    :key="price.id"
                                >
                                    <TableCell class="text-sm">
                                        {{ price.insurance?.name ?? 'Tarif standard' }}
                                    </TableCell>
                                    <TableCell>
                                        <span
                                            class="text-xs bg-muted px-2 py-0.5 rounded-full font-medium"
                                        >
                                            {{ PRICE_CONTEXT_LABELS[price.context] }}
                                        </span>
                                    </TableCell>
                                    <TableCell class="text-sm font-semibold">{{
                                        formatAmount(price.price)
                                    }}</TableCell>
                                    <TableCell class="text-sm text-muted-foreground">{{
                                        formatAmount(price.pbr)
                                    }}</TableCell>
                                    <TableCell class="text-sm text-muted-foreground">
                                        <span v-if="price.coverage_type">
                                            {{ COVERAGE_TYPE_LABELS[price.coverage_type] }} —
                                            {{
                                                price.coverage_type === 'percentage'
                                                    ? `${price.coverage_value}%`
                                                    : formatAmount(price.coverage_value)
                                            }}
                                        </span>
                                        <span v-else class="italic">Aucune</span>
                                    </TableCell>
                                    <TableCell>
                                        <div class="flex items-center gap-0.5">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8"
                                                @click="openEditPrice(price)"
                                                title="Modifier"
                                            >
                                                <Pencil class="w-3.5 h-3.5" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
                                                @click="openDeletePrice(price)"
                                                title="Supprimer"
                                            >
                                                <Trash class="w-3.5 h-3.5" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <div
                        v-else
                        class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center"
                    >
                        Aucun tarif renseigné pour cette prestation.
                    </div>
                </div>
            </div>
        </DialogContent>
    </Dialog>

    <!-- Dialog ajout / modification d'un tarif -->
    <Dialog v-model:open="priceDialogOpen">
        <DialogContent class="sm:max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{ priceDialogMode === 'create' ? 'Ajouter un tarif' : 'Modifier le tarif' }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    {{
                        isInsuranceMode
                            ? 'Définissez la règle de couverture appliquée par cette assurance.'
                            : 'Laissez "Assurance" vide pour définir le tarif standard (hors assurance).'
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Field class="md:col-span-2">
                        <FieldLabel>Assurance</FieldLabel>
                        <Select v-model="priceForm.insurance_id">
                            <SelectTrigger>
                                <SelectValue placeholder="Tarif standard (aucune assurance)" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="(null as any)"
                                    >Tarif standard (aucune assurance)</SelectItem
                                >
                                <SelectItem
                                    v-for="ins in activeInsurances"
                                    :key="ins.id"
                                    :value="ins.id"
                                >
                                    {{ ins.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>

                    <template v-if="!isInsuranceMode">
                        <Field>
                            <FieldLabel
                                >Contexte<span class="text-destructive text-xs">*</span></FieldLabel
                            >
                            <Select v-model="priceForm.context">
                                <SelectTrigger><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="c in contextOptions"
                                        :key="c.value"
                                        :value="c.value"
                                        >{{ c.label }}</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                            <FieldError v-if="priceFormErrors.context">{{
                                priceFormErrors.context
                            }}</FieldError>
                        </Field>

                        <Field>
                            <FieldLabel
                                >Prix (FCFA)<span class="text-destructive text-xs"
                                    >*</span
                                ></FieldLabel
                            >
                            <Input
                                type="number"
                                min="0"
                                step="0.01"
                                v-model.number="priceForm.price"
                                placeholder="0"
                            />
                            <FieldError v-if="priceFormErrors.price">{{
                                priceFormErrors.price
                            }}</FieldError>
                        </Field>
                    </template>

                    <!-- Mode assurance : PBR + couverture -->
                    <template v-else>
                        <Field>
                            <FieldLabel
                                >Prix public (FCFA)<span class="text-destructive text-xs"
                                    >*</span
                                ></FieldLabel
                            >
                            <Input
                                type="number"
                                min="0"
                                step="0.01"
                                v-model.number="priceForm.price"
                                placeholder="0"
                            />
                            <FieldError v-if="priceFormErrors.price">{{
                                priceFormErrors.price
                            }}</FieldError>
                        </Field>

                        <Field>
                            <FieldLabel>PBR</FieldLabel>
                            <Input
                                type="number"
                                min="0"
                                step="0.01"
                                v-model.number="priceForm.pbr"
                                placeholder="Optionnel"
                            />
                        </Field>

                        <Field>
                            <FieldLabel
                                >Type de couverture<span class="text-destructive text-xs"
                                    >*</span
                                ></FieldLabel
                            >
                            <Select v-model="priceForm.coverage_type">
                                <SelectTrigger
                                    ><SelectValue placeholder="Choisir un type"
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="c in coverageTypeOptions"
                                        :key="c.value"
                                        :value="c.value"
                                        >{{ c.label }}</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                            <FieldError v-if="priceFormErrors.coverage_type">{{
                                priceFormErrors.coverage_type
                            }}</FieldError>
                        </Field>

                        <Field class="md:col-span-2">
                            <FieldLabel>
                                Valeur de couverture
                                {{
                                    priceForm.coverage_type === 'percentage'
                                        ? '(%)'
                                        : priceForm.coverage_type === 'fixed_amount'
                                          ? '(FCFA)'
                                          : ''
                                }}
                                <span class="text-destructive text-xs">*</span>
                            </FieldLabel>
                            <Input
                                type="number"
                                min="0"
                                step="0.01"
                                v-model.number="priceForm.coverage_value"
                                :disabled="!priceForm.coverage_type"
                                placeholder="Ex: 80"
                            />
                            <FieldError v-if="priceFormErrors.coverage_value">{{
                                priceFormErrors.coverage_value
                            }}</FieldError>
                        </Field>
                    </template>
                </div>

                <div class="flex items-center justify-between gap-3 pt-2">
                    <Button variant="outline" type="button" @click="closePriceDialog"
                        >Annuler</Button
                    >
                    <Button class="gap-2" :disabled="savingPrice" @click="submitPriceForm">
                        <Spinner v-if="savingPrice" class="w-4 h-4 text-white" />
                        <CreditCard v-else class="w-4 h-4" />
                        {{ priceDialogMode === 'create' ? 'Ajouter' : 'Enregistrer' }}
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>

    <!-- Confirmation suppression tarif -->
    <Dialog v-model:open="deletePriceDialogOpen">
        <DialogContent class="max-w-sm">
            <DialogHeader>
                <DialogTitle class="text-base">Supprimer ce tarif ?</DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Cette action est irréversible.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 mt-2">
                <Button variant="outline" class="flex-1" @click="deletePriceDialogOpen = false"
                    >Annuler</Button
                >
                <Button
                    variant="destructive"
                    class="flex-1 gap-2"
                    @click="confirmDeletePrice"
                    :disabled="deletingPrice"
                >
                    <span v-if="deletingPrice">Suppression...</span>
                    <span v-else>Supprimer</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
