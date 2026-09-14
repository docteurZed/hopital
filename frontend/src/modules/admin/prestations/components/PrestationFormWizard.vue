<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import {
    Button,
    Spinner,
    Input,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Field,
    FieldLabel,
    FieldError,
    Switch,
    Textarea
} from '@/components'
import {
    Building2,
    Check,
    ChevronLeft,
    ChevronRight,
    Info
} from 'lucide-vue-next'
import {
    useUnits
} from '@/composables'
import {
    PrestationType,
    UnitType,
    type PrestationDto,
} from '@/types'
import { onMounted } from 'vue'

const { fetchActiveUnits, activeUnits } = useUnits()

const typeOptions = [
    { value: PrestationType.CONSULTATION, label: 'Consultation' },
    { value: PrestationType.LABORATOIRE, label: 'Laboratoire' },
    { value: PrestationType.IMAGERIE, label: 'Imagerie' },
    { value: PrestationType.SOIN, label: 'Soin' },
    { value: PrestationType.HOSPITALISATION, label: 'Hospitalisation' },
    { value: PrestationType.CHIRURGIE, label: 'Chirurgie' },
    { value: PrestationType.AUTRE, label: 'Autre' }
]

const unitTypeLabels: Record<UnitType, string> = {
    [UnitType.CLINIC]: 'Clinique',
    [UnitType.MEDICO_TECHNIQUE]: 'Médico-technique',
    [UnitType.ADMIN]: 'Administration',
}

const groupedUnits = computed(() => {
    const groups = new Map<string, typeof activeUnits.value>()

    for (const unit of activeUnits.value) {
        const key = unit.type ?? 'autre'
        if (!groups.has(key)) groups.set(key, [])
        groups.get(key)!.push(unit)
    }

    return Array.from(groups.entries()).map(([type, units]) => ({
        type,
        label: unitTypeLabels[type as UnitType] ?? type,
        units,
    }))
})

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

const emit = defineEmits<{
    submit: [payload: any]
}>()

const steps = [
    { key: 'information', label: 'Information', icon: Info },
    { key: 'units', label: 'Unité', icon: Building2 },
] as const

type StepKey = (typeof steps)[number]['key']

const currentStep = ref(0)
const stepErrors = ref<Record<string, string>>({})

const form = ref<PrestationDto>({
    code: '',
    name: '',
    description: '',
    type: null,
    is_active: true,
    unit_ids: [] as number[],
})

onMounted(fetchActiveUnits)

watch(
    () => props.initialValues,
    (prestation) => {
        if (!prestation) return

        form.value = {
            code: prestation.code ?? '',
            name: prestation.name ?? '',
            description: prestation.description ?? '',
            type: prestation.type ?? null,
            is_active: prestation.is_active ?? true,
            unit_ids: (prestation.unit_ids ?? []) as number[],
        }
    },
    { immediate: true },
)


const isLastStep = computed(() => currentStep.value === steps.length - 1)
const currentStepKey = computed<StepKey>(() => steps[currentStep.value]?.key ?? 'information')

function validateStep(stepKey: StepKey): boolean {
    stepErrors.value = {}

    if (stepKey === 'information') {
        if (!form.value.name.trim()) stepErrors.value.name = 'Le nom est obligatoire.'
        if (!form.value.type) stepErrors.value.type = 'Le type est obligatoire.'
    }

    return Object.keys(stepErrors.value).length === 0
}

function goPrev() {
    if (currentStep.value > 0) currentStep.value -= 1
}

function goToStep(index: number) {
    if (index <= currentStep.value) currentStep.value = index
}

function goNext() {
    if (props.submitting) return

    const key = currentStepKey.value
    if (!validateStep(key)) return

    if (isLastStep.value) {
        emitSubmit()
        return
    }

    currentStep.value += 1
}

function isUnitSelected(id: number) {
    return computed({
        get: () => form.value.unit_ids.includes(id),
        set: (checked: boolean) => {
            if (checked) {
                if (!form.value.unit_ids.includes(id)) form.value.unit_ids.push(id)
            } else {
                const idx = form.value.unit_ids.indexOf(id)
                if (idx !== -1) form.value.unit_ids.splice(idx, 1)
            }
        }
    })
}

function emitSubmit() {
    emit('submit', {
        code: form.value.code,
        name: form.value.name,
        description: form.value.description,
        type: form.value.type,
        is_active: false,
        unit_ids: form.value.unit_ids,
    })
}
</script>

<template>
    <div class="mx-auto">
        <div class="flex items-center mb-8">
            <template v-for="(step, index) in steps" :key="step.key">
                <button type="button" class="flex flex-col items-center gap-1.5 min-w-[88px]"
                    :class="index <= currentStep ? 'cursor-pointer' : 'cursor-default'" @click="goToStep(index)">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-semibold transition-colors"
                        :class="index < currentStep
                            ? 'bg-secondary text-white'
                            : index === currentStep
                                ? 'bg-secondary text-white'
                                : 'bg-muted text-muted-foreground border border-border'
                            ">
                        <Check v-if="index < currentStep" class="w-4 h-4" />
                        <component v-else :is="step.icon" class="w-4 h-4" />
                    </div>
                    <span class="text-xs whitespace-nowrap"
                        :class="index === currentStep ? 'font-semibold text-foreground' : 'text-muted-foreground'">
                        {{ step.label }}
                    </span>
                </button>
                <div v-if="index < steps.length - 1" class="flex-1 h-px mx-2 mb-5"
                    :class="index < currentStep ? 'bg-emerald-300 dark:bg-emerald-700' : 'bg-border'" />
            </template>
        </div>

        <div class="rounded-2xl border bg-card p-6 min-h-[420px]">
            <div v-if="currentStepKey === 'information'" class="space-y-8">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-4 rounded-full bg-secondary" />
                    <h3 class="font-semibold">Informations</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <Field>
                        <FieldLabel>
                            Code
                        </FieldLabel>

                        <Input v-model="form.code" placeholder="Code" />

                        <FieldError v-if="stepErrors.code" class="mb-2 block">{{ stepErrors.code }}</FieldError>
                        <FieldError v-else-if="validationErrors?.code?.[0]" class="mb-2 block">{{
                            validationErrors.code[0]
                            }}
                        </FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>
                            Nom
                            <span class="text-destructive text-xs">*</span>
                        </FieldLabel>

                        <Input v-model="form.name" placeholder="Nom de la prestation" />

                        <FieldError v-if="stepErrors.name" class="mb-2 block">{{ stepErrors.name }}</FieldError>
                        <FieldError v-else-if="validationErrors?.name?.[0]" class="mb-2 block">{{
                            validationErrors.name[0]
                            }}
                        </FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>
                            Type
                            <span class="text-destructive text-xs">*</span>
                        </FieldLabel>

                        <Select v-model="form.type">
                            <SelectTrigger>
                                <SelectValue placeholder="Non precise" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="type in typeOptions" :key="type.value" :value="type.value">
                                    {{ type.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <FieldError v-if="stepErrors.type" class="mb-2 block">{{ stepErrors.type }}</FieldError>
                        <FieldError v-else-if="validationErrors?.type?.[0]" class="mb-2 block">{{
                            validationErrors.type[0]
                            }}
                        </FieldError>
                    </Field>

                    <Field class="md:col-span-2">
                        <FieldLabel>
                            Description
                        </FieldLabel>

                        <Textarea v-model="form.description" />

                        <FieldError v-if="stepErrors.description">
                            {{ stepErrors.description }}
                        </FieldError>
                        <FieldError v-else-if="validationErrors?.description?.[0]">
                            {{ validationErrors.description[0] }}
                        </FieldError>
                    </Field>

                </div>
            </div>

            <div v-else-if="currentStepKey === 'units'" class="space-y-8">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-4 rounded-full bg-blue-500" />
                    <h3 class="font-semibold">Unités</h3>
                </div>

                <div class="flex items-center justify-between">
                    <FieldLabel class="text-sm font-semibold">Unités dans lesquelles cette prestation est disponible
                    </FieldLabel>
                    <span class="text-xs text-muted-foreground">
                        {{ form.unit_ids.length }} selectionnée{{ form.unit_ids.length > 1 ? 's' : '' }}
                    </span>
                </div>

                <div v-if="activeUnits.length" class="space-y-6 overflow-y-auto pr-1">
                    <div v-for="group in groupedUnits" :key="group.type">
                        <h4 class="text-xs font-semibold text-muted-foreground uppercase tracking-wide mb-2">
                            {{ group.label }}
                            <span class="font-normal normal-case">({{ group.units.length }})</span>
                        </h4>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                            <div v-for="unit in group.units" :key="unit.id"
                                class="flex items-center justify-between px-3 py-2 rounded-lg border border-border bg-background/50 hover:bg-muted/60 transition-colors text-xs md:text-sm">
                                <span class="truncate">{{ unit.name }}</span>
                                <Switch v-model="isUnitSelected(unit.id).value" />
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else
                    class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-4 px-6 text-center">
                    Aucune unité disponible
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between mt-5">
            <Button variant="outline" type="button" :disabled="currentStep === 0" class="gap-1" @click="goPrev">
                <ChevronLeft class="w-4 h-4" /> Precedent
            </Button>
            <Button type="button" class="gap-1 bg-secondary hover:bg-teal-700 text-white" :disabled="submitting"
                @click="goNext">
                <span v-if="submitting" class="flex items-center gap-2">
                    <Spinner class="w-4 h-4 text-white" />
                    {{ mode === 'create' ? 'Creation en cours...' : 'Envoi en cours...' }}
                </span>
                <template v-else>
                    {{ isLastStep ? mode === 'create' ? 'Creer le profil' : 'Enregistrer les modifications' : 'Suivant'
                    }}
                    <ChevronRight v-if="!isLastStep" class="w-4 h-4" />
                </template>
            </Button>
        </div>
    </div>
</template>
