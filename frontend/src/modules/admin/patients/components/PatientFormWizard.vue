<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import {
	Button, Spinner, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
	Field, FieldLabel, FieldError, Switch, Textarea,
	Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription,
	Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components'
import { Check, ChevronLeft, ChevronRight, User, Phone, ShieldCheck, Plus, Pencil, Trash, Star } from 'lucide-vue-next'
import { useInsurances } from '@/composables'
import { toDateInputValue } from '@/lib/utils'
import {
	MARITAL_STATUS_LABELS,
	type PatientDto, type PatientInsurance, type PatientInsurancePayload,
} from '@/types'

const genderOptions = [
	{ value: 'male', label: 'Masculin' },
	{ value: 'female', label: 'Féminin' },
]

const maritalStatusOptions = Object.entries(MARITAL_STATUS_LABELS).map(([value, label]) => ({ value, label }))

const { activeInsurances, fetchActiveInsurances } = useInsurances()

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
	submit: [payload: PatientDto]
}>()

const steps = [
	{ key: 'identity', label: 'Identité', icon: User },
	{ key: 'contact', label: 'Contact', icon: Phone },
	{ key: 'insurances', label: 'Assurances', icon: ShieldCheck },
] as const

type StepKey = (typeof steps)[number]['key']

const currentStep = ref(0)
const stepErrors = ref<Record<string, string>>({})

function defaultForm(): PatientDto {
	return {
		gender: null,
		first_name: '',
		last_name: '',
		email: '',
		phone: '',
		address: '',
		birth_date: null,
		uncertain_birth_date: false,
		estimated_age: null,
		profession: '',
		marital_status: null,
		emergency_contact_name: '',
		emergency_contact_phone: '',
		emergency_contact_relationship: '',
		insurances: [],
	}
}

const form = ref<PatientDto>(defaultForm())

onMounted(fetchActiveInsurances)

watch(
	() => props.initialValues,
	(patient) => {
		if (!patient) return

		form.value = {
			gender: patient.gender ?? null,
			first_name: patient.first_name ?? '',
			last_name: patient.last_name ?? '',
			email: patient.email ?? '',
			phone: patient.phone ?? '',
			address: patient.address ?? '',
			birth_date: toDateInputValue(patient.birth_date) || null,
			uncertain_birth_date: patient.uncertain_birth_date ?? false,
			estimated_age: patient.estimated_age ?? null,
			profession: patient.profession ?? '',
			marital_status: patient.marital_status ?? null,
			emergency_contact_name: patient.emergency_contact_name ?? '',
			emergency_contact_phone: patient.emergency_contact_phone ?? '',
			emergency_contact_relationship: patient.emergency_contact_relationship ?? '',
			insurances: (patient.insurances ?? []).map((i: PatientInsurance) => ({
				id: i.id,
				reference: i.reference,
				is_primary: i.is_primary,
				is_active: i.is_active,
				valid_from: toDateInputValue(i.valid_from) || null,
				valid_until: toDateInputValue(i.valid_until) || null,
			})),
		}
	},
	{ immediate: true },
)

watch(() => form.value.uncertain_birth_date, (uncertain) => {
	if (uncertain) {
		form.value.birth_date = null
	} else {
		form.value.estimated_age = null
	}
})

const isLastStep = computed(() => currentStep.value === steps.length - 1)
const currentStepKey = computed<StepKey>(() => steps[currentStep.value]?.key ?? 'identity')
const birthDateInput = computed({
	get: () => toDateInputValue(form.value.birth_date),
	set: (value: string | number | undefined) => {
		form.value.birth_date = typeof value === 'string' && value !== '' ? value : null
	},
})
const estimatedAgeInput = computed({
	get: () => form.value.estimated_age ?? undefined,
	set: (value: string | number | undefined) => {
		if (value === '' || value === undefined) {
			form.value.estimated_age = null
			return
		}

		const parsed = typeof value === 'number' ? value : Number(value)
		form.value.estimated_age = Number.isFinite(parsed) ? parsed : null
	},
})

function validateStep(stepKey: StepKey): boolean {
	stepErrors.value = {}

	if (stepKey === 'identity') {
		if (!form.value.first_name.trim()) stepErrors.value.first_name = 'Le prénom est obligatoire.'
		if (!form.value.last_name.trim()) stepErrors.value.last_name = 'Le nom est obligatoire.'

		if (form.value.uncertain_birth_date) {
			if (!form.value.estimated_age) stepErrors.value.estimated_age = "L'âge estimé est obligatoire."
		} else if (!form.value.birth_date) {
			stepErrors.value.birth_date = 'La date de naissance est obligatoire.'
		}
	}

	if (stepKey === 'contact') {
		if (!form.value.phone?.trim()) stepErrors.value.phone = 'Le téléphone est obligatoire.'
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

	if (!validateStep(currentStepKey.value)) return

	if (isLastStep.value) {
		emit('submit', { ...form.value })
		return
	}

	currentStep.value += 1
}

// ------- Gestion des assurances (sous-liste éditable) -------
const insuranceDialogOpen = ref(false)
const editingInsuranceIndex = ref<number | null>(null)

type InsuranceFormState = {
	id: number | null
	reference: string
	is_primary: boolean
	is_active: boolean
	valid_from: string | null
	valid_until: string | null
}

function defaultInsuranceEntry(): InsuranceFormState {
	return {
		id: null,
		reference: '',
		is_primary: form.value.insurances.length === 0, // la première ajoutée devient principale par défaut
		is_active: true,
		valid_from: null,
		valid_until: null,
	}
}

const insuranceForm = ref<InsuranceFormState>(defaultInsuranceEntry())
const insuranceFormErrors = ref<Record<string, string>>({})
const insuranceValidFromInput = computed({
	get: () => toDateInputValue(insuranceForm.value.valid_from),
	set: (value: string | number | undefined) => {
		insuranceForm.value.valid_from = typeof value === 'string' && value !== '' ? value : null
	},
})
const insuranceValidUntilInput = computed({
	get: () => toDateInputValue(insuranceForm.value.valid_until),
	set: (value: string | number | undefined) => {
		insuranceForm.value.valid_until = typeof value === 'string' && value !== '' ? value : null
	},
})

function openAddInsurance() {
	editingInsuranceIndex.value = null
	insuranceForm.value = defaultInsuranceEntry()
	insuranceFormErrors.value = {}
	insuranceDialogOpen.value = true
}

function openEditInsurance(index: number) {
	editingInsuranceIndex.value = index
	const insurance = form.value.insurances[index]
	insuranceForm.value = {
		id: insurance?.id ?? null,
		reference: insurance?.reference ?? '',
		is_primary: insurance?.is_primary ?? false,
		is_active: insurance?.is_active ?? true,
		valid_from: insurance?.valid_from ?? null,
		valid_until: insurance?.valid_until ?? null,
	}
	insuranceFormErrors.value = {}
	insuranceDialogOpen.value = true
}

function closeInsuranceDialog() {
	insuranceDialogOpen.value = false
	editingInsuranceIndex.value = null
}

function validateInsuranceForm() {
	insuranceFormErrors.value = {}

	if (!insuranceForm.value.id) {
		insuranceFormErrors.value.id = "L'assurance est obligatoire."
	}
	if (!insuranceForm.value.reference.trim()) {
		insuranceFormErrors.value.reference = "Le numéro d'adhérent est obligatoire."
	}

	return Object.keys(insuranceFormErrors.value).length === 0
}

function submitInsuranceForm() {
	if (!validateInsuranceForm()) return

	const entry: PatientInsurancePayload = {
		id: insuranceForm.value.id as number,
		reference: insuranceForm.value.reference.trim(),
		is_primary: insuranceForm.value.is_primary,
		is_active: insuranceForm.value.is_active,
		valid_from: insuranceForm.value.valid_from,
		valid_until: insuranceForm.value.valid_until,
	}

	// Une seule assurance principale à la fois
	if (entry.is_primary) {
		form.value.insurances = form.value.insurances.map((i) => ({ ...i, is_primary: false }))
	}

	if (editingInsuranceIndex.value !== null) {
		form.value.insurances[editingInsuranceIndex.value] = entry
	} else {
		form.value.insurances.push(entry)
	}

	closeInsuranceDialog()
}

function removeInsurance(index: number) {
	const wasPrimary = form.value.insurances[index]?.is_primary
	form.value.insurances.splice(index, 1)

	// Si on retire la principale et qu'il en reste, la première devient principale
	if (wasPrimary) {
		const nextPrimary = form.value.insurances[0]
		if (nextPrimary) nextPrimary.is_primary = true
	}
}

function insuranceNameFor(insuranceId: number): string {
	return activeInsurances.value.find((i) => i.id === insuranceId)?.name ?? '—'
}
</script>

<template>
	<div class="mx-auto">
		<div class="flex items-center mb-8">
			<template v-for="(step, index) in steps" :key="step.key">
				<button type="button" class="flex flex-col items-center gap-1.5 min-w-[88px]"
					:class="index <= currentStep ? 'cursor-pointer' : 'cursor-default'" @click="goToStep(index)">
					<div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-semibold transition-colors"
						:class="index <= currentStep ? 'bg-secondary text-white' : 'bg-muted text-muted-foreground border border-border'">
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
			<!-- Étape 1 : Identité -->
			<div v-if="currentStepKey === 'identity'" class="space-y-8">
				<div class="flex items-center gap-2">
					<div class="w-1 h-4 rounded-full bg-secondary" />
					<h3 class="font-semibold">Identité</h3>
				</div>

				<div class="grid grid-cols-1 md:grid-cols-2 gap-8">
					<Field>
						<FieldLabel>Prénom<span class="text-destructive text-xs">*</span></FieldLabel>
						<Input v-model="form.first_name" placeholder="Prénom" />
						<FieldError v-if="stepErrors.first_name">{{ stepErrors.first_name }}</FieldError>
						<FieldError v-else-if="validationErrors?.first_name?.[0]">{{ validationErrors.first_name[0] }}
						</FieldError>
					</Field>

					<Field>
						<FieldLabel>Nom<span class="text-destructive text-xs">*</span></FieldLabel>
						<Input v-model="form.last_name" placeholder="Nom" />
						<FieldError v-if="stepErrors.last_name">{{ stepErrors.last_name }}</FieldError>
						<FieldError v-else-if="validationErrors?.last_name?.[0]">{{ validationErrors.last_name[0] }}
						</FieldError>
					</Field>

					<Field>
						<FieldLabel>Sexe</FieldLabel>
						<Select v-model="form.gender">
							<SelectTrigger>
								<SelectValue placeholder="Non précisé" />
							</SelectTrigger>
							<SelectContent>
								<SelectItem v-for="g in genderOptions" :key="g.value" :value="g.value">{{ g.label }}
								</SelectItem>
							</SelectContent>
						</Select>
					</Field>

					<Field>
						<FieldLabel>Profession</FieldLabel>
						<Input v-model="form.profession" placeholder="Profession (optionnel)" />
					</Field>

					<Field class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
						<div class="flex items-center justify-between h-10 px-1">
							<div>
								<FieldLabel class="mb-0">Date de naissance inconnue</FieldLabel>
								<p class="text-[10px] text-muted-foreground">Le patient ne connaît pas sa date exacte de
									naissance.
								</p>
							</div>
							<Switch v-model="form.uncertain_birth_date" />
						</div>
					</Field>

					<Field v-if="!form.uncertain_birth_date">
						<FieldLabel>Date de naissance<span class="text-destructive text-xs">*</span></FieldLabel>
						<Input type="date" v-model="birthDateInput" />
						<FieldError v-if="stepErrors.birth_date">{{ stepErrors.birth_date }}</FieldError>
						<FieldError v-else-if="validationErrors?.birth_date?.[0]">{{ validationErrors.birth_date[0] }}
						</FieldError>
					</Field>

					<Field v-else>
						<FieldLabel>Âge estimé (années)<span class="text-destructive text-xs">*</span></FieldLabel>
						<Input type="number" min="0" max="120" v-model="estimatedAgeInput"
							placeholder="Ex: 45" />
						<FieldError v-if="stepErrors.estimated_age">{{ stepErrors.estimated_age }}</FieldError>
					</Field>
				</div>
			</div>

			<!-- Étape 2 : Contact -->
			<div v-else-if="currentStepKey === 'contact'" class="space-y-8">
				<div class="flex items-center gap-2">
					<div class="w-1 h-4 rounded-full bg-blue-500" />
					<h3 class="font-semibold">Contact</h3>
				</div>

				<div class="grid grid-cols-1 md:grid-cols-2 gap-8">
					<Field>
						<FieldLabel>Téléphone<span class="text-destructive text-xs">*</span></FieldLabel>
						<Input v-model="form.phone" placeholder="Téléphone" />
						<FieldError v-if="stepErrors.phone">{{ stepErrors.phone }}</FieldError>
						<FieldError v-else-if="validationErrors?.phone?.[0]">{{ validationErrors.phone[0] }}
						</FieldError>
					</Field>

					<Field>
						<FieldLabel>Email</FieldLabel>
						<Input type="email" v-model="form.email" placeholder="Email (optionnel)" />
						<FieldError v-if="validationErrors?.email?.[0]">{{ validationErrors.email[0] }}</FieldError>
					</Field>

					<Field class="md:col-span-2">
						<FieldLabel>Adresse</FieldLabel>
						<Textarea v-model="form.address" rows="3" placeholder="Adresse (optionnel)" />
					</Field>

					<Field>
						<FieldLabel>Situation matrimoniale</FieldLabel>
						<Select v-model="form.marital_status">
							<SelectTrigger>
								<SelectValue placeholder="Non précisé" />
							</SelectTrigger>
							<SelectContent>
								<SelectItem v-for="m in maritalStatusOptions" :key="m.value" :value="m.value">{{ m.label
									}}
								</SelectItem>
							</SelectContent>
						</Select>
					</Field>

					<div class="md:col-span-2 rounded-xl border bg-muted/20 p-4 space-y-4">
						<h4 class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">
							Personne à contacter en cas d'urgence
						</h4>
						<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
							<Field>
								<FieldLabel>Nom</FieldLabel>
								<Input v-model="form.emergency_contact_name" placeholder="Nom complet" />
							</Field>
							<Field>
								<FieldLabel>Téléphone</FieldLabel>
								<Input v-model="form.emergency_contact_phone" placeholder="Téléphone" />
							</Field>
							<Field>
								<FieldLabel>Lien</FieldLabel>
								<Input v-model="form.emergency_contact_relationship" placeholder="Ex: Époux, Fils..." />
							</Field>
						</div>
					</div>
				</div>
			</div>

			<!-- Étape 3 : Assurances -->
			<div v-else-if="currentStepKey === 'insurances'" class="space-y-6">
				<div class="flex items-center justify-between">
					<div class="flex items-center gap-2">
						<div class="w-1 h-4 rounded-full bg-amber-500" />
						<h3 class="font-semibold">Assurances</h3>
					</div>
					<Button size="sm" type="button" class="gap-1" @click="openAddInsurance">
						<Plus class="w-4 h-4" /> Ajouter une assurance
					</Button>
				</div>

				<div v-if="form.insurances.length" class="rounded-xl border overflow-hidden">
					<Table>
						<TableHeader>
							<TableRow class="bg-muted/20 hover:bg-muted/20">
								<TableHead class="text-xs">Assurance</TableHead>
								<TableHead class="text-xs">Référence</TableHead>
								<TableHead class="text-xs">Statut</TableHead>
								<TableHead class="text-xs">Actions</TableHead>
							</TableRow>
						</TableHeader>
						<TableBody>
							<TableRow v-for="(insurance, index) in form.insurances" :key="index">
								<TableCell class="text-sm font-medium">
									{{ insuranceNameFor(insurance.id) }}
								</TableCell>
								<TableCell>
									<code class="text-xs bg-muted px-2 py-0.5 rounded font-mono">{{ insurance.reference
								}}</code>
								</TableCell>
								<TableCell>
									<div class="flex items-center gap-1.5 flex-wrap">
										<span v-if="insurance.is_primary"
											class="inline-flex items-center gap-1 text-xs bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300 px-2 py-0.5 rounded-full font-semibold">
											<Star class="w-3 h-3" /> Principale
										</span>
										<span class="text-xs px-2 py-0.5 rounded-full font-medium"
											:class="insurance.is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950' : 'bg-muted text-muted-foreground'">
											{{ insurance.is_active ? 'Active' : 'Inactive' }}
										</span>
									</div>
								</TableCell>
								<TableCell>
									<div class="flex items-center gap-0.5">
										<Button variant="ghost" size="icon" class="h-8 w-8" type="button"
											@click="openEditInsurance(index)">
											<Pencil class="w-3.5 h-3.5" />
										</Button>
										<Button variant="ghost" size="icon"
											class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
											type="button" @click="removeInsurance(index)">
											<Trash class="w-3.5 h-3.5" />
										</Button>
									</div>
								</TableCell>
							</TableRow>
						</TableBody>
					</Table>
				</div>

				<div v-else
					class="border border-dashed rounded-xl text-sm text-muted-foreground italic py-6 text-center">
					Aucune assurance renseignée pour ce patient.
				</div>
			</div>
		</div>

		<div class="flex items-center justify-between mt-5">
			<Button variant="outline" type="button" :disabled="currentStep === 0" class="gap-1" @click="goPrev">
				<ChevronLeft class="w-4 h-4" /> Précédent
			</Button>
			<Button type="button" class="gap-1 bg-secondary hover:bg-teal-700 text-white" :disabled="submitting"
				@click="goNext">
				<span v-if="submitting" class="flex items-center gap-2">
					<Spinner class="w-4 h-4 text-white" />
					{{ mode === 'create' ? 'Création en cours...' : 'Envoi en cours...' }}
				</span>
				<template v-else>
					{{ isLastStep ? (mode === 'create' ? 'Créer le patient' : 'Enregistrer les modifications') :
						'Suivant' }}
					<ChevronRight v-if="!isLastStep" class="w-4 h-4" />
				</template>
			</Button>
		</div>
	</div>

	<!-- Dialog ajout / modification d'une assurance -->
	<Dialog v-model:open="insuranceDialogOpen">
		<DialogContent class="sm:max-w-2xl w-full max-h-[90vh] overflow-y-auto">
			<DialogHeader>
				<DialogTitle class="text-base">
					{{ editingInsuranceIndex !== null ? "Modifier l'assurance" : 'Ajouter une assurance' }}
				</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					Renseignez les informations de couverture pour ce patient.
				</DialogDescription>
			</DialogHeader>

			<div class="space-y-4">
				<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
					<Field>
						<FieldLabel>Assurance<span class="text-destructive text-xs">*</span></FieldLabel>
						<Select v-model="insuranceForm.id">
							<SelectTrigger>
								<SelectValue placeholder="Choisir une assurance" />
							</SelectTrigger>
							<SelectContent>
								<SelectItem v-for="ins in activeInsurances" :key="ins.id" :value="ins.id">{{ ins.name }}
								</SelectItem>
							</SelectContent>
						</Select>
						<FieldError v-if="insuranceFormErrors.id">{{ insuranceFormErrors.id }}
						</FieldError>
					</Field>

					<Field>
						<FieldLabel>Numéro d'adhérent<span class="text-destructive text-xs">*</span></FieldLabel>
						<Input v-model="insuranceForm.reference" placeholder="Numéro chez l'assureur" />
						<FieldError v-if="insuranceFormErrors.reference">{{ insuranceFormErrors.reference }}
						</FieldError>
					</Field>

					<Field>
						<FieldLabel>Valide à partir du</FieldLabel>
						<Input type="date" v-model="insuranceValidFromInput" />
					</Field>

					<Field>
						<FieldLabel>Valide jusqu'au</FieldLabel>
						<Input type="date" v-model="insuranceValidUntilInput" />
					</Field>

					<Field>
						<div class="flex items-center justify-between h-10 px-1">
							<FieldLabel class="mb-0">Assurance principale</FieldLabel>
							<Switch v-model="insuranceForm.is_primary" />
						</div>
					</Field>

					<Field>
						<div class="flex items-center justify-between h-10 px-1">
							<FieldLabel class="mb-0">Active</FieldLabel>
							<Switch v-model="insuranceForm.is_active" />
						</div>
					</Field>
				</div>

				<div class="flex items-center justify-between gap-3 pt-2">
					<Button variant="outline" type="button" @click="closeInsuranceDialog">Annuler</Button>
					<Button type="button" @click="submitInsuranceForm">
						{{ editingInsuranceIndex !== null ? 'Enregistrer' : 'Ajouter' }}
					</Button>
				</div>
			</div>
		</DialogContent>
	</Dialog>
</template>