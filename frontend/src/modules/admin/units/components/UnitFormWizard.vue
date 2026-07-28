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
    Info,
    Layers
} from 'lucide-vue-next'
import {
    usePrestations,
} from '@/composables'
import {
    PrestationType,
    UnitType,
    type UnitDto,
} from '@/types'
import { onMounted } from 'vue'

const { fetchActivePrestations, activePrestations } = usePrestations()

const typeOptions = [
    { value: UnitType.CLINIC, label: 'Clinique' },
    { value: UnitType.MEDICO_TECHNIQUE, label: 'Medico-technique' },
    { value: UnitType.ADMIN, label: 'Administration' },
]

const prestationTypeLabels: Record<PrestationType, string> = {
    [PrestationType.CONSULTATION]: 'Consultation',
    [PrestationType.LABORATOIRE]: 'Laboratoire',
    [PrestationType.IMAGERIE]: 'Imagerie',
    [PrestationType.SOIN]: 'Soin',
    [PrestationType.HOSPITALISATION]: 'Hospitalisation',
    [PrestationType.CHIRURGIE]: 'Chirurgie',
    [PrestationType.AUTRE]: 'Autre',
}

const groupedPrestations = computed(() => {
    const groups = new Map<string, typeof activePrestations.value>()

    for (const prestation of activePrestations.value) {
        const key = prestation.type ?? 'autre'
        if (!groups.has(key)) groups.set(key, [])
        groups.get(key)!.push(prestation)
    }

    return Array.from(groups.entries()).map(([type, prestations]) => ({
        type,
        label: prestationTypeLabels[type as PrestationType] ?? type,
        prestations,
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
    { key: 'prestations', label: 'Prestation', icon: Layers },
] as const

type StepKey = (typeof steps)[number]['key']

const currentStep = ref(0)
const stepErrors = ref<Record<string, string>>({})

const form = ref<UnitDto>({
    name: '',
    description: '',
    type: null,
    is_active: true,
    prestation_ids: [] as number[],
})

onMounted(fetchActivePrestations)

watch(
    () => props.initialValues,
    (unit) => {
        if (!unit) return

        form.value = {
            name: unit.name ?? '',
            description: unit.description ?? '',
            type: unit.type ?? null,
            is_active: unit.is_active ?? true,
            prestation_ids: (unit.prestation_ids ?? []) as number[],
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

function isPrestationSelected(id: number) {
    return computed({
        get: () => form.value.prestation_ids.includes(id),
        set: (checked: boolean) => {
            if (checked) {
                if (!form.value.prestation_ids.includes(id)) form.value.prestation_ids.push(id)
            } else {
                const idx = form.value.prestation_ids.indexOf(id)
                if (idx !== -1) form.value.prestation_ids.splice(idx, 1)
            }
        }
    })
}

function emitSubmit() {
    emit('submit', {
        name: form.value.name,
        description: form.value.description,
        type: form.value.type,
        is_active: form.value.is_active ?? false,
        prestation_ids: form.value.prestation_ids,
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

            <div v-else-if="currentStepKey === 'prestations'" class="space-y-8">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-4 rounded-full bg-blue-500" />
                    <h3 class="font-semibold">Prestations</h3>
                </div>

                <div class="flex items-center justify-between">
                    <FieldLabel class="text-sm font-semibold">Prestations disponibles dans cette unité</FieldLabel>
                    <span class="text-xs text-muted-foreground">
                        {{ form.prestation_ids.length }} selectionnée{{ form.prestation_ids.length > 1 ? 's' : '' }}
                    </span>
                </div>

                <div v-if="activePrestations.length" class="space-y-6 overflow-y-auto pr-1">
                    <div v-for="group in groupedPrestations" :key="group.type">
                        <h4 class="text-xs font-semibold text-muted-foreground uppercase tracking-wide mb-2">
                            {{ group.label }}
                            <span class="font-normal normal-case">({{ group.prestations.length }})</span>
                        </h4>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                            <div v-for="prestation in group.prestations" :key="prestation.id"
                                class="flex items-center justify-between px-3 py-2 rounded-lg border border-border bg-background/50 hover:bg-muted/60 transition-colors text-xs md:text-sm">
                                <span class="truncate">{{ prestation.name }}</span>
                                <Switch v-model="isPrestationSelected(prestation.id).value" />
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else
                    class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-4 px-6 text-center">
                    Aucune prestation disponible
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
