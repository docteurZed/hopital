<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import {
    Button,
    Field,
    FieldError,
    FieldLabel,
    Input,
    Spinner,
} from '@/components'
import { Check, ChevronLeft, ChevronRight, Info, Package, Trash } from 'lucide-vue-next'
import type { ConsumableDto, ConsumableStockDto } from '@/types'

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

const emit = defineEmits<{ submit: [payload: ConsumableDto] }>()
const currentStep = ref(0)
const stepErrors = ref<Record<string, string>>({})

const steps = [
    { key: 'information', label: 'Informations', icon: Info },
    { key: 'stocks', label: 'Stocks', icon: Package },
] as const

const emptyStock = (): ConsumableStockDto => ({
    batch_number: '',
    expiry_date: '',
    quantity_on_hand: 0,
    unit_cost: 0,
    unit_price: 0,
    received_at: new Date().toISOString().split('T')[0],
    notes: '',
})

const emptyForm = (): ConsumableDto => ({
    code: null,
    name: '',
    category: '',
    unit: '',
    is_active: true,
    stocks: [emptyStock()],
})

const form = ref<ConsumableDto>(emptyForm())

const isLastStep = computed(() => currentStep.value === steps.length - 1)
const currentStepKey = computed(() => steps[currentStep.value]?.key ?? 'information')

function addStock() {
    form.value.stocks ??= []
    form.value.stocks.push(emptyStock())
}

function removeStock(index: number) {
    if ((form.value.stocks?.length ?? 0) > 1) form.value.stocks?.splice(index, 1)
}

function validateStep(): boolean {
    stepErrors.value = {}
    if (currentStepKey.value === 'information') {
        if (!form.value.name.trim()) stepErrors.value.name = 'Le nom est obligatoire.'
        if (!form.value.unit) stepErrors.value.unit = 'L\'unité est obligatoire.'
    }
    if (currentStepKey.value === 'stocks') {
        form.value.stocks?.forEach((stock, index) => {
            if (stock.quantity_on_hand === undefined || stock.quantity_on_hand < 0)
                stepErrors.value[`stocks.${index}.quantity_on_hand`] = 'La quantité doit être >= 0.'
            if (stock.unit_cost === undefined || stock.unit_cost < 0)
                stepErrors.value[`stocks.${index}.unit_cost`] = 'Le coût doit être >= 0.'
            if (stock.unit_price === undefined || stock.unit_price < 0)
                stepErrors.value[`stocks.${index}.unit_price`] = 'Le prix doit être >= 0.'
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
            name: form.value.name.trim(),
            category: form.value.category?.trim() || undefined,
            code: form.value.code?.trim() || null,
        })
    } else currentStep.value++
}

onMounted(() => {
    if (props.initialValues) {
        form.value = {
            code: props.initialValues.code ?? null,
            name: props.initialValues.name ?? '',
            category: props.initialValues.category ?? '',
            unit: props.initialValues.unit ?? '',
            is_active: props.initialValues.is_active ?? true,
            stocks: props.initialValues.stocks?.map((stock: any) => ({
                ...stock,
                batch_number: stock.batch_number ?? '',
                expiry_date: stock.expiry_date ?? '',
                received_at: stock.received_at ? stock.received_at.split('T')[0] : new Date().toISOString().split('T')[0],
                notes: stock.notes ?? '',
            })) ?? [emptyStock()],
        }
    }
})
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
                        <Check v-if="index < currentStep" class="w-4 h-4" />
                        <component v-else :is="step.icon" class="w-4 h-4" />
                    </div>
                    <span
                        class="text-xs whitespace-nowrap"
                        :class="index === currentStep ? 'font-semibold' : 'text-muted-foreground'"
                    >{{ step.label }}</span>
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
                    <Field>
                        <FieldLabel>Nom <span class="text-destructive">*</span></FieldLabel>
                        <Input v-model="form.name" placeholder="Nom du consommable" />
                        <FieldError>{{ stepErrors.name || validationErrors?.name?.[0] }}</FieldError>
                    </Field>
                    <Field>
                        <FieldLabel>Code</FieldLabel>
                        <Input
                            :model-value="form.code ?? ''"
                            placeholder="Code (auto-généré)"
                            disabled
                        />
                    </Field>
                    <Field>
                        <FieldLabel>Catégorie</FieldLabel>
                        <Input v-model="form.category" placeholder="Ex : Pansements, Seringues..." />
                    </Field>
                    <Field>
                        <FieldLabel>Unité <span class="text-destructive">*</span></FieldLabel>
                        <Input v-model="form.unit" placeholder="Ex : Boîte, Unité, ml..." />
                        <FieldError>{{ stepErrors.unit || validationErrors?.unit?.[0] }}</FieldError>
                    </Field>
                </div>
            </div>

            <div v-else class="space-y-5">
                <div
                    v-for="(stock, index) in form.stocks"
                    :key="index"
                    class="rounded-xl border p-4 space-y-4"
                >
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold">Lot {{ index + 1 }}</h3>
                        <Button
                            v-if="(form.stocks?.length ?? 0) > 1"
                            variant="ghost"
                            size="icon"
                            class="text-destructive"
                            @click="removeStock(index)"
                        >
                            <Trash class="w-4 h-4" />
                        </Button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <Field>
                            <FieldLabel>Numéro de lot</FieldLabel>
                            <Input
                                v-model="stock.batch_number"
                                placeholder="Ex : LOT-2024-001"
                            />
                        </Field>
                        <Field>
                            <FieldLabel>Date d'expiration</FieldLabel>
                            <Input
                                v-model="stock.expiry_date"
                                type="date"
                            />
                        </Field>
                        <Field>
                            <FieldLabel>Date de réception</FieldLabel>
                            <Input
                                v-model="stock.received_at"
                                type="date"
                            />
                        </Field>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <Field>
                            <FieldLabel>Quantité <span class="text-destructive">*</span></FieldLabel>
                            <Input
                                v-model.number="stock.quantity_on_hand"
                                type="number"
                                min="0"
                                step="0.01"
                            />
                            <FieldError>{{ stepErrors[`stocks.${index}.quantity_on_hand`] }}</FieldError>
                        </Field>
                        <Field>
                            <FieldLabel>Coût unitaire <span class="text-destructive">*</span></FieldLabel>
                            <Input
                                v-model.number="stock.unit_cost"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                            />
                            <FieldError>{{ stepErrors[`stocks.${index}.unit_cost`] }}</FieldError>
                        </Field>
                        <Field>
                            <FieldLabel>Prix unitaire <span class="text-destructive">*</span></FieldLabel>
                            <Input
                                v-model.number="stock.unit_price"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                            />
                            <FieldError>{{ stepErrors[`stocks.${index}.unit_price`] }}</FieldError>
                        </Field>
                    </div>
                    <Field>
                        <FieldLabel>Notes</FieldLabel>
                        <Input
                            v-model="stock.notes"
                            placeholder="Notes additionnelles..."
                        />
                    </Field>
                </div>
                <Button type="button" variant="outline" @click="addStock">
                    Ajouter un lot
                </Button>
            </div>
        </div>

        <div class="flex items-center justify-between mt-5">
            <Button
                variant="outline"
                type="button"
                :disabled="currentStep === 0"
                @click="goPrev"
            >
                <ChevronLeft class="w-4 h-4" /> Précédent
            </Button>
            <Button type="button" :disabled="submitting" @click="goNext">
                <Spinner v-if="submitting" class="w-4 h-4 mr-2" />
                {{ isLastStep ? 'Enregistrer' : 'Suivant' }}
                <ChevronRight v-if="!isLastStep" class="w-4 h-4" />
            </Button>
        </div>
    </div>
</template>
