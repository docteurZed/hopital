<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import {
    Button,
    CustomSelect,
    Field,
    FieldError,
    FieldLabel,
    Input,
    Popover,
    PopoverTrigger,
    Spinner,
} from '@/components'
import { Check, ChevronLeft, ChevronRight, ChevronsUpDown, Info, Package, Tags, Trash } from 'lucide-vue-next'
import {
    useInsurances,
    useMedicationDcis,
    useMedicationForms,
    useMedicationRoutes,
} from '@/composables'
import type { MedicationDto, MedicationPackagingDto, MedicationPriceDto } from '@/types'

const props = withDefaults(
    defineProps<{
        mode: 'create' | 'edit'
        validationErrors?: Record<string, string[]>
        submitting?: boolean
        initialValues?: Record<string, any> | null
    }>(),
    {
        validationErrors: () => ({}),
        submitting: false,
        initialValues: null,
    },
)

const emit = defineEmits<{ submit: [payload: MedicationDto] }>()
const currentStep = ref(0)
const stepErrors = ref<Record<string, string>>({})

const { fetchTotalMedicationDcis, totalMedicationDcis } = useMedicationDcis()
const { fetchTotalMedicationForms, totalMedicationForms } = useMedicationForms()
const { fetchTotalMedicationRoutes, totalMedicationRoutes } = useMedicationRoutes()
const { fetchActiveInsurances, activeInsurances } = useInsurances()

const steps = [
    { key: 'information', label: 'Informations', icon: Info },
    { key: 'packagings', label: 'Conditionnements', icon: Package },
    { key: 'prices', label: 'Tarifs', icon: Tags },
] as const

const emptyPackaging = (): MedicationPackagingDto => ({
    name: '',
    type: 'boite',
    quantity: 1,
    unit: 'unite',
    prices: [],
})
const emptyForm = (): MedicationDto => ({
    medication_dci_id: 0,
    medication_form_id: 0,
    medication_route_id: 0,
    brand: '',
    code: null,
    dose: '',
    is_active: true,
    packagings: [emptyPackaging()],
})
const form = ref<MedicationDto>(emptyForm())

const typeOptions = [
    { value: 'boite', label: 'Boîte' },
    { value: 'flacon', label: 'Flacon' },
    { value: 'plaquette', label: 'Plaquette' },
    { value: 'ampoule', label: 'Ampoule' },
    { value: 'sachet', label: 'Sachet' },
    { value: 'autre', label: 'Autre' },
]
const unitOptions = [
    { value: 'comprime', label: 'Comprimé' },
    { value: 'gellule', label: 'Gélule' },
    { value: 'ampoule', label: 'Ampoule' },
    { value: 'flacon', label: 'Flacon' },
    { value: 'sachet', label: 'Sachet' },
    { value: 'suppositoire', label: 'Suppositoire' },
    { value: 'unite', label: 'Unité' },
    { value: 'ml', label: 'ml' },
    { value: 'g', label: 'g' },
    { value: 'mg', label: 'mg' },
    { value: 'autre', label: 'Autre' },
]
const coverageOptions = [
    { value: 'percentage', label: 'Pourcentage' },
    { value: 'fixed_amount', label: 'Montant fixe' },
]

const dciOptions = computed(() => totalMedicationDcis.value.map(item => ({ value: item.id, label: item.name })))
const formOptions = computed(() => totalMedicationForms.value.map(item => ({ value: item.id, label: item.name })))
const routeOptions = computed(() => totalMedicationRoutes.value.map(item => ({ value: item.id, label: item.name })))
const insuranceOptions = computed(() => activeInsurances.value.map(item => ({ value: item.id, label: item.name })))

function selectedLabel(options: { value: string | number; label: string }[], value: string | number, placeholder: string) {
    return options.find(option => option.value === value)?.label ?? placeholder
}

const isLastStep = computed(() => currentStep.value === steps.length - 1)
const currentStepKey = computed(() => steps[currentStep.value]?.key ?? 'information')

function addPackaging() {
    form.value.packagings?.push(emptyPackaging())
}
function removePackaging(index: number) {
    if ((form.value.packagings?.length ?? 0) > 1) form.value.packagings?.splice(index, 1)
}
function addPrice(packaging: MedicationPackagingDto) {
    packaging.prices ??= []
    packaging.prices.push({
        insurance_id: null,
        price: 0,
        pbr: 0,
        coverage_type: null,
        coverage_value: 0,
    })
}
function removePrice(packaging: MedicationPackagingDto, index: number) {
    packaging.prices?.splice(index, 1)
}

function validateStep(): boolean {
    stepErrors.value = {}
    if (currentStepKey.value === 'information') {
        if (!form.value.brand.trim()) stepErrors.value.brand = 'Le nom est obligatoire.'
        if (!form.value.dose.trim()) stepErrors.value.dose = 'La dose est obligatoire.'
        if (!form.value.medication_dci_id)
            stepErrors.value.medication_dci_id = 'Le DCI est obligatoire.'
        if (!form.value.medication_form_id)
            stepErrors.value.medication_form_id = 'La forme est obligatoire.'
        if (!form.value.medication_route_id)
            stepErrors.value.medication_route_id = 'La voie est obligatoire.'
    }
    if (currentStepKey.value === 'packagings') {
        form.value.packagings?.forEach((packaging, index) => {
            if (!packaging.name.trim())
                stepErrors.value[`packagings.${index}.name`] = 'Le nom est obligatoire.'
        })
    }
    if (currentStepKey.value === 'prices') {
        form.value.packagings?.forEach((packaging, index) => {
            if (!packaging.prices?.length)
                stepErrors.value[`packagings.${index}.prices`] = 'Au moins un tarif est obligatoire.'
        })
    }
    return Object.keys(stepErrors.value).length === 0
}
function goPrev() {
    if (currentStep.value > 0) currentStep.value--
}
function goToStep(index: number) {
    if (index <= currentStep.value) currentStep.value = index
}
function goNext() {
    if (props.submitting || !validateStep()) return
    if (isLastStep.value) {
        emit('submit', {
            ...form.value,
            brand: form.value.brand.trim(),
            dose: form.value.dose.trim(),
            code: form.value.code?.trim() || null,
        })
    } else currentStep.value++
}

watch(
    () => props.initialValues,
    (value) => {
        if (!value) return
        form.value = {
            medication_dci_id: value.medication_dci_id ?? value.dci?.id ?? 0,
            medication_form_id: value.medication_form_id ?? value.form?.id ?? 0,
            medication_route_id: value.medication_route_id ?? value.route?.id ?? 0,
            brand: value.brand?.name ?? value.brand ?? '',
            code: value.code ?? null,
            dose: value.dose ?? '',
            is_active: value.is_active ?? true,
            packagings: value.packagings?.map((packaging: any) => ({
                ...packaging,
                prices: packaging.prices ?? [],
            })) ?? [emptyPackaging()],
        }
    },
    { immediate: true },
)

onMounted(() =>
    Promise.all([
        fetchTotalMedicationDcis(),
        fetchTotalMedicationForms(),
        fetchTotalMedicationRoutes(),
        fetchActiveInsurances(),
    ]),
)
</script>

<template>
    <div class="mx-auto">
        <div class="flex items-center mb-8">
            <template v-for="(step, index) in steps" :key="step.key">
                <button
                    type="button"
                    class="flex flex-col items-center gap-1.5 min-w-[88px]"
                    :class="index <= currentStep ? 'cursor-pointer' : 'cursor-default'"
                    @click="goToStep(index)"
                >
                    <div
                        class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-semibold"
                        :class="
                            index <= currentStep
                                ? 'bg-secondary text-white'
                                : 'bg-muted text-muted-foreground border border-border'
                        "
                    >
                        <Check v-if="index < currentStep" class="w-4 h-4" /><component
                            v-else
                            :is="step.icon"
                            class="w-4 h-4"
                        />
                    </div>
                    <span
                        class="text-xs whitespace-nowrap"
                        :class="index === currentStep ? 'font-semibold' : 'text-muted-foreground'"
                        >{{ step.label }}</span
                    >
                </button>
                <div
                    v-if="index < steps.length - 1"
                    class="flex-1 h-px mx-2 mb-5"
                    :class="index < currentStep ? 'bg-emerald-300' : 'bg-border'"
                />
            </template>
        </div>

        <div class="rounded-2xl border bg-card p-6 min-h-[420px]">
            <div v-if="currentStepKey === 'information'" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <Field
                        ><FieldLabel>Nom <span class="text-destructive">*</span></FieldLabel
                        ><Input v-model="form.brand" placeholder="Nom du médicament" /><FieldError>{{
                            stepErrors.brand || validationErrors?.brand?.[0]
                        }}</FieldError></Field
                    >
                    <Field
                        ><FieldLabel>Dose <span class="text-destructive">*</span></FieldLabel
                        ><Input v-model="form.dose" placeholder="Ex : 500 mg" /><FieldError>{{
                            stepErrors.dose || validationErrors?.dose?.[0]
                        }}</FieldError></Field
                    >
                    <Field
                        ><FieldLabel>Code</FieldLabel
                        ><Input
                            :model-value="form.code ?? ''"
                            placeholder="Code (optionnel)"
                            @update:model-value="(value) => (form.code = String(value))"
                    /></Field>
                    <Field
                        ><FieldLabel>DCI <span class="text-destructive">*</span></FieldLabel
                        ><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal" :class="!form.medication_dci_id && 'text-muted-foreground'"><span class="truncate">{{ selectedLabel(dciOptions, form.medication_dci_id, 'Sélectionner un DCI') }}</span><ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" /></Button></PopoverTrigger><CustomSelect :options="dciOptions" :model-value="form.medication_dci_id" searchable search-placeholder="Rechercher un DCI..." @update:model-value="(value) => (form.medication_dci_id = value as number)" /></Popover
                        ><FieldError>{{
                            stepErrors.medication_dci_id || validationErrors?.medication_dci_id?.[0]
                        }}</FieldError></Field
                    >
                    <Field
                        ><FieldLabel>Forme <span class="text-destructive">*</span></FieldLabel
                        ><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal" :class="!form.medication_form_id && 'text-muted-foreground'"><span class="truncate">{{ selectedLabel(formOptions, form.medication_form_id, 'Sélectionner une forme') }}</span><ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" /></Button></PopoverTrigger><CustomSelect :options="formOptions" :model-value="form.medication_form_id" searchable search-placeholder="Rechercher une forme..." @update:model-value="(value) => (form.medication_form_id = value as number)" /></Popover
                        ><FieldError>{{
                            stepErrors.medication_form_id ||
                            validationErrors?.medication_form_id?.[0]
                        }}</FieldError></Field
                    >
                    <Field class="md:col-span-2"
                        ><FieldLabel
                            >Voie d’administration
                            <span class="text-destructive">*</span></FieldLabel
                        ><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal" :class="!form.medication_route_id && 'text-muted-foreground'"><span class="truncate">{{ selectedLabel(routeOptions, form.medication_route_id, 'Sélectionner une voie') }}</span><ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" /></Button></PopoverTrigger><CustomSelect :options="routeOptions" :model-value="form.medication_route_id" searchable search-placeholder="Rechercher une voie..." @update:model-value="(value) => (form.medication_route_id = value as number)" /></Popover
                        ><FieldError>{{
                            stepErrors.medication_route_id ||
                            validationErrors?.medication_route_id?.[0]
                        }}</FieldError></Field
                    >
                </div>
            </div>

            <div v-else-if="currentStepKey === 'packagings'" class="space-y-5">
                <div
                    v-for="(packaging, index) in form.packagings"
                    :key="index"
                    class="rounded-xl border p-4 space-y-4"
                >
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold">Conditionnement {{ index + 1 }}</h3>
                        <Button
                            v-if="(form.packagings?.length ?? 0) > 1"
                            variant="ghost"
                            size="icon"
                            class="text-destructive"
                            @click="removePackaging(index)"
                            ><Trash class="w-4 h-4"
                        /></Button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <Field
                            ><FieldLabel>Nom <span class="text-destructive">*</span></FieldLabel
                            ><Input
                                v-model="packaging.name"
                                placeholder="Ex : boîte de 20"
                            /><FieldError>{{
                                stepErrors[`packagings.${index}.name`] ||
                                validationErrors?.[`packagings.${index}.name`]?.[0]
                            }}</FieldError></Field
                        ><Field
                            ><FieldLabel>Type</FieldLabel
                            ><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal"><span class="truncate">{{ selectedLabel(typeOptions, packaging.type, 'Type') }}</span><ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" /></Button></PopoverTrigger><CustomSelect :options="typeOptions" :model-value="packaging.type" searchable search-placeholder="Rechercher un type..." @update:model-value="(value) => (packaging.type = value as MedicationPackagingDto['type'])" /></Popover></Field
                        ><Field
                            ><FieldLabel>Quantité</FieldLabel
                            ><Input
                                v-model.number="packaging.quantity"
                                type="number"
                                min="1"
                            /><FieldError>{{
                                validationErrors?.[`packagings.${index}.quantity`]?.[0]
                            }}</FieldError></Field
                        ><Field
                            ><FieldLabel>Unité</FieldLabel
                            ><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal"><span class="truncate">{{ selectedLabel(unitOptions, packaging.unit ?? 'unite', 'Unité') }}</span><ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" /></Button></PopoverTrigger><CustomSelect :options="unitOptions" :model-value="packaging.unit ?? 'unite'" searchable search-placeholder="Rechercher une unité..." @update:model-value="(value) => (packaging.unit = value as MedicationPackagingDto['unit'])" /></Popover></Field
                        >
                    </div>
                </div>
                <Button type="button" variant="outline" @click="addPackaging"
                    >Ajouter un conditionnement</Button
                >
            </div>

            <div v-else class="space-y-5">
                <div
                    v-for="(packaging, packagingIndex) in form.packagings"
                    :key="packagingIndex"
                    class="rounded-xl border p-4 space-y-4"
                >
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold">
                            {{ packaging.name || `Conditionnement ${packagingIndex + 1}` }}
                        </h3>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="addPrice(packaging)"
                            >Ajouter un tarif</Button
                        >
                    </div>
                    <div v-if="!packaging.prices?.length" class="text-sm text-muted-foreground">
                        Aucun tarif renseigné.
                    </div>
                    <FieldError v-if="stepErrors[`packagings.${packagingIndex}.prices`]">
                        {{ stepErrors[`packagings.${packagingIndex}.prices`] }}
                    </FieldError>
                    <div
                        v-for="(price, priceIndex) in packaging.prices"
                        :key="priceIndex"
                        class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end"
                    >
                        <Field
                            ><FieldLabel>Assurance</FieldLabel
                            ><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal" :class="!price.insurance_id && 'text-muted-foreground'"><span class="truncate">{{ selectedLabel(insuranceOptions, price.insurance_id ?? '', 'Assurance') }}</span><ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" /></Button></PopoverTrigger><CustomSelect :options="insuranceOptions" :model-value="price.insurance_id ?? ''" searchable search-placeholder="Rechercher une assurance..." @update:model-value="(value) => (price.insurance_id = value as number)" /></Popover></Field
                        ><Field
                            ><FieldLabel>Prix</FieldLabel
                            ><Input v-model.number="price.price" type="number" min="0" /></Field
                        ><Field
                            ><FieldLabel>PBR</FieldLabel
                            ><Input v-model.number="price.pbr" type="number" min="0" /></Field
                        ><Field
                            ><FieldLabel>Couverture</FieldLabel
                            ><Popover><PopoverTrigger as-child><Button variant="outline" type="button" class="w-full justify-between font-normal" :class="!price.coverage_type && 'text-muted-foreground'"><span class="truncate">{{ selectedLabel(coverageOptions, price.coverage_type ?? '', 'Couverture') }}</span><ChevronsUpDown class="w-4 h-4 opacity-50 shrink-0" /></Button></PopoverTrigger><CustomSelect :options="coverageOptions" :model-value="price.coverage_type ?? ''" searchable search-placeholder="Rechercher un type..." @update:model-value="(value) => (price.coverage_type = value as MedicationPriceDto['coverage_type'])" /></Popover></Field
                        ><Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="text-destructive"
                            title="Supprimer le tarif"
                            @click="removePrice(packaging, priceIndex)"
                            ><Trash class="w-4 h-4"
                        /></Button>
                    </div>
                </div>
            </div>
        </div>
        <div class="flex items-center justify-between mt-5">
            <Button variant="outline" type="button" :disabled="currentStep === 0" @click="goPrev"
                ><ChevronLeft class="w-4 h-4" /> Précédent</Button
            ><Button type="button" :disabled="submitting" @click="goNext"
                ><Spinner v-if="submitting" class="w-4 h-4 mr-2" />{{
                    isLastStep
                        ? mode === 'create'
                            ? 'Créer le médicament'
                            : 'Enregistrer les modifications'
                        : 'Suivant'
                }}<ChevronRight v-if="!isLastStep" class="w-4 h-4 ml-1"
            /></Button>
        </div>
    </div>
</template>
