<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import {
    Button,
    CustomSelect,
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
    Popover, PopoverTrigger
} from '@/components'
import {
    User,
    Mail,
    ShieldCheck,
    Building2,
    Check,
    Plus,
    Star,
    X,
    ChevronLeft,
    ChevronRight,
    ChevronsUpDown
} from 'lucide-vue-next'
import {
    getPermissionLabel,
    getResponsibilityLabel,
    getAllowedRoleOptions,
    getRoleGroup,
    getRoleLabel
} from '@/composables'
import {
    UserGender,
    UserResponsibility,
    UserTitle,
    type RoleWithPermissions,
    type UnitType
} from '@/types'

interface UnitOption {
    id: number
    name: string
    type: UnitType | null
}

interface UnitAssignment {
    unit_id: number | null
    responsibility: string
    is_primary: boolean
}

interface FormData {
    title: string
    first_name: string
    last_name: string
    gender: string
    birth_date: string
    email: string
    phone: string
    address: string
    role: string
    specialty: string
    is_active: boolean
    permissions: string[]
    units: UnitAssignment[]
}

interface PermissionGroup {
    key: 'clinical' | 'admin' | 'tech'
    label: string
    permissions: string[]
}

const props = withDefaults(
    defineProps<{
        mode: 'create' | 'edit'
        roles: RoleWithPermissions[]
        permissions: string[]
        unitOptions: UnitOption[]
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
    { key: 'identite', label: 'Identite', icon: User },
    { key: 'contact', label: 'Contact', icon: Mail },
    { key: 'role', label: 'Role et permissions', icon: ShieldCheck },
] as const

type StepKey = (typeof steps)[number]['key']

const titleOptions = [
    { value: UserTitle.DR, label: 'Dr' },
    { value: UserTitle.PR, label: 'Pr' },
    { value: UserTitle.MR, label: 'M.' },
    { value: UserTitle.MME, label: 'Mme' },
    { value: UserTitle.MLLE, label: 'Mlle' },
]

const genderOptions = [
    { value: UserGender.MALE, label: 'Masculin' },
    { value: UserGender.FEMALE, label: 'Feminin' },
]

const responsibilityOptions = [
    { value: UserResponsibility.HEAD, label: getResponsibilityLabel(UserResponsibility.HEAD) },
    { value: UserResponsibility.DEPUTY_HEAD, label: getResponsibilityLabel(UserResponsibility.DEPUTY_HEAD) },
    { value: UserResponsibility.SUPERVISOR, label: getResponsibilityLabel(UserResponsibility.SUPERVISOR) },
    { value: UserResponsibility.COORDINATOR, label: getResponsibilityLabel(UserResponsibility.COORDINATOR) },
    { value: UserResponsibility.MEMBER, label: getResponsibilityLabel(UserResponsibility.MEMBER) },
    { value: UserResponsibility.INTERN, label: getResponsibilityLabel(UserResponsibility.INTERN) },
    { value: UserResponsibility.RESIDENT, label: getResponsibilityLabel(UserResponsibility.RESIDENT) },
    { value: UserResponsibility.OBSERVER, label: getResponsibilityLabel(UserResponsibility.OBSERVER) },
]

const roleGroups = computed(() => {
    const groups: {
        clinical: { label: string; roles: RoleWithPermissions[] }
        admin: { label: string; roles: RoleWithPermissions[] }
        tech: { label: string; roles: RoleWithPermissions[] }
    } = {
        clinical: { label: 'Clinique', roles: [] },
        admin: { label: 'Administration', roles: [] },
        tech: { label: 'Support', roles: [] },
    }

    for (const role of props.roles) {
        if (
            [
                'medecin',
                'infirmier',
                'sage_femme',
                'laborantin',
                'technicien_radio',
                'pharmacien'
            ].includes(role.name)
        ) {
            groups.clinical.roles.push(role)
            continue
        }

        if (
            [
                'super_administrateur',
                'administrateur',
                'direction',
                'secretaire',
                'caissier',
                'comptable'
            ].includes(role.name)
        ) {
            groups.admin.roles.push(role)
            continue
        }

        groups.tech.roles.push(role)
    }

    return groups
})

const selectedUnitTypes = computed<UnitType[]>(() =>
    form.value.units
        .map((assignment) => props.unitOptions.find((unit) => unit.id === assignment.unit_id)?.type)
        .filter((type): type is UnitType => Boolean(type)),
)

const allowedUnitTypes = computed(() => selectedUnitTypes.value)

const roleSelectOptions = computed(() => {
    const allowed = getAllowedRoleOptions(props.roles, allowedUnitTypes.value)
    const groups = {
        clinical: { label: 'Clinique', roles: [] as RoleWithPermissions[] },
        admin: { label: 'Administration', roles: [] as RoleWithPermissions[] },
        tech: { label: 'Support', roles: [] as RoleWithPermissions[] },
    }

    for (const role of allowed) {
        if (
            [
                'medecin',
                'infirmier',
                'sage_femme',
                'laborantin',
                'technicien_radio',
                'pharmacien',
            ].includes(role.name)
        ) {
            groups.clinical.roles.push(role)
            continue
        }

        if (
            [
                'super_administrateur',
                'administrateur',
                'direction',
                'secretaire',
                'caissier',
                'comptable',
            ].includes(role.name)
        ) {
            groups.admin.roles.push(role)
            continue
        }

        groups.tech.roles.push(role)
    }

    const options: { value: string; label: string; group: string }[] = []
    for (const group of Object.values(groups)) {
        for (const role of group.roles) {
            options.push({ value: role.name, label: getRoleLabel(role.name), group: group.label })
        }
    }
    return options
})

const selectedRoleLabel = computed(() => {
    const role = props.roles.find((r) => r.name === form.value.role)
    return role ? getRoleLabel(role.name) : 'Sélectionner un rôle'
})

const availablePermissionGroups = computed<PermissionGroup[]>(() => {
    const groups: Record<PermissionGroup['key'], PermissionGroup> = {
        clinical: { key: 'clinical', label: 'Clinique', permissions: [] },
        admin: { key: 'admin', label: 'Administration', permissions: [] },
        tech: { key: 'tech', label: 'Support', permissions: [] },
    }

    const allowedRoles = getAllowedRoleOptions(props.roles, allowedUnitTypes.value)
    const seenPermissions = new Set<string>()

    for (const role of allowedRoles) {
        const groupKey = getRoleGroup(role.name) ?? 'tech'
        for (const permission of role.permissions ?? []) {
            if (seenPermissions.has(permission)) continue

            seenPermissions.add(permission)
            groups[groupKey].permissions.push(permission)
        }
    }

    return (Object.values(groups) as PermissionGroup[])
        .filter((group) => group.permissions.length > 0)
        .map((group) => ({
            ...group,
            permissions: [...group.permissions].sort((a, b) =>
                getPermissionLabel(a).localeCompare(getPermissionLabel(b)),
            ),
        }))
})

// Unités : options pour le select d'unité et celui de responsabilité
const unitSelectOptions = computed(() =>
    props.unitOptions.map((u) => ({ value: u.id, label: u.name })),
)

function availableUnitOptions(currentIndex: number) {
    const selectedIds = form.value.units
        .filter((_, index) => index !== currentIndex)
        .map((unit) => unit.unit_id)
        .filter((id): id is number => id !== null)

    return props.unitOptions
        .filter((u) => !selectedIds.includes(u.id))
        .map((u) => ({ value: u.id, label: u.name }))
}

const responsibilitySelectOptions = computed(() =>
    responsibilityOptions.map((r) => ({ value: r.value, label: r.label })),
)

function unitLabel(unitId: number | null) {
    if (!unitId) return 'Choisir une unité'
    return props.unitOptions.find((u) => u.id === unitId)?.name ?? 'Choisir une unité'
}

function responsibilityLabel(value: string) {
    return getResponsibilityLabel(value)
}

const currentStep = ref(0)
const stepErrors = ref<Record<string, string>>({})

const form = ref<FormData>({
    title: '',
    first_name: '',
    last_name: '',
    gender: '',
    birth_date: '',
    email: '',
    phone: '',
    address: '',
    role: '',
    specialty: '',
    is_active: true,
    permissions: [],
    units: [],
})

watch(
    () => props.initialValues,
    (user) => {
        if (!user) return

        form.value = {
            title: user.title ?? '',
            first_name: user.first_name ?? '',
            last_name: user.last_name ?? '',
            gender: user.gender ?? '',
            birth_date: user.birth_date ? String(user.birth_date).slice(0, 10) : '',
            email: user.email ?? '',
            phone: user.phone ?? '',
            address: user.address ?? '',
            role: user.role ?? '',
            specialty: user.specialty ?? '',
            is_active: user.is_active ?? true,
            permissions: user.permissions ?? [],
            units: (user.units ?? []).map((u: any) => ({
                unit_id: u.id,
                responsibility: u.pivot?.responsibility ?? u.responsibility ?? UserResponsibility.MEMBER,
                is_primary: u.pivot?.is_primary ?? u.is_primary ?? false,
            })),
        }
    },
    { immediate: true },
)

const isLastStep = computed(() => currentStep.value === steps.length - 1)
const currentStepKey = computed<StepKey>(() => steps[currentStep.value]?.key ?? 'identite')

function roleLabel(roleName: string) {
    return getRoleLabel(roleName)
}

function selectRole(value: string) {
    form.value.role = value
    const role = props.roles.find((r) => r.name === value)
    form.value.permissions = role?.permissions ? [...role.permissions] : []
}

function togglePermission(key: string, checked: boolean) {
    if (checked) {
        if (!form.value.permissions.includes(key)) form.value.permissions.push(key)
    } else {
        const idx = form.value.permissions.indexOf(key)
        if (idx !== -1) form.value.permissions.splice(idx, 1)
    }
}

function addUnit() {
    form.value.units.push({
        unit_id: null,
        responsibility: UserResponsibility.MEMBER,
        is_primary: form.value.units.length === 0,
    })
}

function removeUnit(index: number) {
    const wasPrimary = form.value.units[index]?.is_primary
    form.value.units.splice(index, 1)

    if (wasPrimary && form.value.units.length > 0) {
        const firstUnit = form.value.units[0]
        if (firstUnit) firstUnit.is_primary = true
    }
}

function setPrimaryUnit(index: number) {
    form.value.units.forEach((unit, i) => {
        unit.is_primary = i === index
    })
}

function validateStep(stepKey: StepKey): boolean {
    stepErrors.value = {}

    if (stepKey === 'identite') {
        if (!form.value.title.trim()) stepErrors.value.title = 'Le titre est obligatoire.'
        if (!form.value.first_name.trim()) stepErrors.value.first_name = 'Le prénom est obligatoire.'
        if (!form.value.last_name.trim()) stepErrors.value.last_name = 'Le nom est obligatoire.'
    }

    if (stepKey === 'contact') {
        if (!form.value.email.trim()) stepErrors.value.email = "L'email est obligatoire."
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.value.email)) {
            stepErrors.value.email = "L'email n'est pas valide."
        }

        if (!form.value.phone.trim()) stepErrors.value.phone = 'Le numéro de téléphone est obligatoire.'
        else if (form.value.phone.trim().length > 20) {
            stepErrors.value.phone = 'Le numéro de téléphone ne doit pas dépasser 20 caractères.'
        }
    }

    if (stepKey === 'role') {
        if (!form.value.role) stepErrors.value.role = 'Le rôle est obligatoire.'

        if (form.value.units.length === 0) {
            stepErrors.value.unit_ids = 'Au moins une unité est obligatoire.'
        } else if (!form.value.units.some((unit) => unit.is_primary)) {
            stepErrors.value.unit_ids = 'Au moins une unité principale est obligatoire.'
        }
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

function emitSubmit() {
    emit('submit', {
        title: form.value.title || null,
        first_name: form.value.first_name,
        last_name: form.value.last_name,
        gender: form.value.gender || null,
        birth_date: form.value.birth_date || null,
        email: form.value.email,
        phone: form.value.phone.trim(),
        address: form.value.address || null,
        specialty: form.value.specialty || null,
        role: form.value.role,
        is_active: form.value.is_active,
        permissions: form.value.permissions,
        units: form.value.units
            .filter((u) => !!u.unit_id)
            .map((u) => ({
                unit_id: u.unit_id,
                responsibility: u.responsibility,
                is_primary: u.is_primary,
            })),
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
            <div v-if="currentStepKey === 'identite'" class="space-y-8">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-4 rounded-full bg-secondary" />
                    <h3 class="font-semibold">Identité</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <Field>
                        <FieldLabel>
                            Titre
                            <span class="text-destructive text-xs">*</span>
                        </FieldLabel>

                        <Select v-model="form.title">
                            <SelectTrigger>
                                <SelectValue placeholder="Aucun" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="title in titleOptions" :key="title.value" :value="title.value">
                                    {{ title.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <FieldError v-if="stepErrors.title" class="mb-2 block">{{ stepErrors.title }}</FieldError>
                        <FieldError v-else-if="validationErrors?.title?.[0]" class="mb-2 block">{{
                            validationErrors.title[0]
                        }}
                        </FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>Genre</FieldLabel>
                        <Select v-model="form.gender">
                            <SelectTrigger>
                                <SelectValue placeholder="Non precise" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="gender in genderOptions" :key="gender.value" :value="gender.value">
                                    {{ gender.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>

                    <Field>
                        <FieldLabel>
                            Prenom(s)
                            <span class="text-destructive text-xs">*</span>
                        </FieldLabel>

                        <Input v-model="form.first_name" placeholder="Jean" />

                        <FieldError v-if="stepErrors.first_name">
                            {{ stepErrors.first_name }}
                        </FieldError>
                        <FieldError v-else-if="validationErrors?.first_name?.[0]">
                            {{ validationErrors.first_name[0] }}
                        </FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>
                            Nom
                            <span class="text-destructive text-xs">*</span>
                        </FieldLabel>

                        <Input v-model="form.last_name" placeholder="Dupont" />

                        <FieldError v-if="stepErrors.last_name">
                            {{ stepErrors.last_name }}
                        </FieldError>
                        <FieldError v-else-if="validationErrors?.last_name?.[0]">
                            {{ validationErrors.last_name[0] }}
                        </FieldError>
                    </Field>

                    <Field class="md:col-span-2">
                        <FieldLabel>Date de naissance</FieldLabel>

                        <Input type="date" v-model="form.birth_date" />
                    </Field>
                </div>
            </div>

            <div v-else-if="currentStepKey === 'contact'" class="space-y-8">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-4 rounded-full bg-blue-500" />
                    <h3 class="font-semibold">Contact</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <Field class="md:col-span-2">
                        <FieldLabel>
                            Email
                            <span class="text-destructive text-xs">*</span>
                        </FieldLabel>

                        <Input type="email" v-model="form.email" placeholder="jean.dupont@hopital.tg" />

                        <FieldError v-if="stepErrors.email">
                            {{ stepErrors.email }}
                        </FieldError>
                        <FieldError v-else-if="validationErrors?.email?.[0]">
                            {{ validationErrors.email[0] }}
                        </FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>
                            Telephone
                            <span class="text-destructive text-xs">*</span>
                        </FieldLabel>

                        <Input v-model="form.phone" placeholder="+228 90 00 00 00" />

                        <FieldError v-if="stepErrors.phone">
                            {{ stepErrors.phone }}
                        </FieldError>
                        <FieldError v-else-if="validationErrors?.phone?.[0]">
                            {{ validationErrors.phone[0] }}
                        </FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>Adresse</FieldLabel>
                        <Input v-model="form.address" placeholder="Lomé, Togo" />
                    </Field>
                </div>
            </div>

            <div v-else-if="currentStepKey === 'role'" class="space-y-8">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-4 rounded-full bg-violet-500" />
                    <h3 class="font-semibold">Rôle, permissions et départements</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <Field class="md:col-span-2">
                        <div class="flex items-center justify-between">
                            <FieldLabel>
                                Unité
                                <span class="text-destructive text-xs">*</span>
                            </FieldLabel>

                            <Button type="button" variant="outline" size="sm" class="h-7 text-xs gap-1"
                                @click="addUnit">
                                <Plus class="w-3 h-3" /> Ajouter
                            </Button>
                        </div>

                        <div class="p-4 rounded-xl border border-dashed">
                            <div v-if="form.units.length === 0" class="text-center text-muted-foreground text-sm">
                                Aucune unité affectée pour le moment.
                            </div>

                            <div class="space-y-2">
                                <div v-for="(unitEntry, idx) in form.units" :key="idx"
                                    class="p-3 rounded-xl border space-y-3" :class="unitEntry.is_primary
                                        ? 'border-secondary/40 bg-secondary/20'
                                        : 'bg-muted/20'
                                        ">
                                    <div class="flex items-center justify-between">
                                        <button type="button"
                                            class="flex items-center gap-1.5 text-xs transition-colors cursor-pointer"
                                            :class="unitEntry.is_primary
                                                ? 'text-primary font-medium'
                                                : 'text-muted-foreground hover:text-primary'
                                                " @click="setPrimaryUnit(idx)">
                                            <Star class="w-3.5 h-3.5"
                                                :class="unitEntry.is_primary ? 'fill-primary text-primary' : ''" />
                                            {{ unitEntry.is_primary ? 'Unité principale' : 'Definir comme principale' }}
                                        </button>
                                        <button type="button"
                                            class="text-muted-foreground hover:text-destructive transition-colors cursor-pointer"
                                            @click="removeUnit(idx)">
                                            <X class="w-4 h-4" />
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <Popover>
                                            <PopoverTrigger as-child>
                                                <Button variant="outline" type="button" size="sm"
                                                    class="h-8 text-xs justify-between font-normal"
                                                    :class="!unitEntry.unit_id && 'text-muted-foreground'">
                                                    <span class="truncate">{{ unitLabel(unitEntry.unit_id) }}</span>
                                                    <ChevronsUpDown class="w-3.5 h-3.5 opacity-50 shrink-0" />
                                                </Button>
                                            </PopoverTrigger>
                                            <CustomSelect :options="availableUnitOptions(idx)"
                                                :model-value="unitEntry.unit_id ?? ''" searchable
                                                search-placeholder="Rechercher une unité..."
                                                @update:model-value="(v) => (unitEntry.unit_id = v as number)" />
                                        </Popover>

                                        <Popover>
                                            <PopoverTrigger as-child>
                                                <Button variant="outline" type="button" size="sm"
                                                    class="h-8 text-xs justify-between font-normal">
                                                    <span class="truncate">{{
                                                        responsibilityLabel(unitEntry.responsibility)
                                                        }}</span>
                                                    <ChevronsUpDown class="w-3.5 h-3.5 opacity-50 shrink-0" />
                                                </Button>
                                            </PopoverTrigger>
                                            <CustomSelect :options="responsibilitySelectOptions"
                                                :model-value="unitEntry.responsibility"
                                                @update:model-value="(v) => (unitEntry.responsibility = v as string)" />
                                        </Popover>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <FieldError v-if="stepErrors.unit_ids" class="mb-2 block">{{ stepErrors.unit_ids }}</FieldError>
                        <FieldError v-else-if="validationErrors?.unit_ids?.[0]" class="mb-2 block">{{
                            validationErrors.unit_ids[0]
                        }}
                        </FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>
                            Rôle
                            <span class="text-destructive text-xs">*</span>
                        </FieldLabel>

                        <Popover>
                            <PopoverTrigger as-child>
                                <Button variant="outline" type="button" class="w-full justify-between font-normal"
                                    :class="!form.role && 'text-muted-foreground'">
                                    {{ selectedRoleLabel }}
                                    <ChevronsUpDown class="w-4 h-4 opacity-50" />
                                </Button>
                            </PopoverTrigger>
                            <CustomSelect :options="roleSelectOptions" :model-value="form.role" searchable
                                search-placeholder="Rechercher un rôle..."
                                @update:model-value="(v: string) => selectRole(v)" />
                        </Popover>

                        <FieldError v-if="stepErrors.role" class="mb-2 block">{{ stepErrors.role }}</FieldError>
                        <FieldError v-else-if="validationErrors?.role?.[0]" class="mb-2 block">{{
                            validationErrors.role[0]
                            }}
                        </FieldError>
                    </Field>

                    <Field>
                        <FieldLabel>Specialité</FieldLabel>
                        <Input v-model="form.specialty" placeholder="ex : Cardiologie, Pediatrie..." />
                    </Field>

                    <Field class="md:col-span-2">
                        <div class="flex items-center justify-between">
                            <FieldLabel class="text-sm font-semibold">Permissions</FieldLabel>
                            <span class="text-xs text-muted-foreground">
                                {{ form.permissions.length }} selectionnée{{ form.permissions.length > 1 ? 's' : '' }}
                            </span>
                        </div>
                        <div class="space-y-4 max-h-72 overflow-y-auto pr-1">
                            <div v-for="group in availablePermissionGroups" :key="group.key" class="space-y-2">
                                <div class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                    {{ group.label }}
                                </div>
                                <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-2">
                                    <div v-for="perm in group.permissions" :key="perm"
                                        class="flex items-center justify-between px-3 py-2 rounded-lg border border-border bg-background/50 hover:bg-muted/60 transition-colors text-xs md:text-sm">
                                        <span class="truncate">{{ getPermissionLabel(perm) }}</span>
                                        <Switch :model-value="form.permissions.includes(perm)"
                                            @update:model-value="(v: boolean) => togglePermission(perm, v)" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </Field>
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
