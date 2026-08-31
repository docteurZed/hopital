<script setup lang="ts">
import { onMounted, ref } from 'vue'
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
	Spinner,
	Switch,
	Table,
	TableBody,
	TableCell,
	TableHead,
	TableHeader,
	TableRow,
	Textarea,
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import {
	Building2,
	ChevronLeft,
	Eye,
	Hash,
	Pencil,
	Phone,
    Pill,
	Save,
	Search,
	Text,
	ToggleRight,
	Trash,
} from 'lucide-vue-next'
import { useMedications } from '@/composables'
import { type Medications as MedicationRecord, type MedicationDto, PermissionEnum } from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'
import router from '@/router'

const auth = useAuthStore()

const {
	medications,
	loading,
	fetchMedications,
	createMedication,
	updateMedication,
	deleteMedication,
	toggleMedicationStatus,
	validationErrors,
	meta,
	stats,
	query
} = useMedications()

// ------- Table state -------
const tableSearch = ref('')

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const medicationToDelete = ref<MedicationRecord | null>(null)
const deleting = ref(false)

// ------- Status toggle dialog -------
const statusDialogOpen = ref(false)
const medicationToToggle = ref<MedicationRecord | null>(null)
const togglingStatus = ref(false)

// ------- Create / Edit / View dialog -------
const medicationDialogOpen = ref(false)
const medicationDialogMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedMedication = ref<MedicationRecord | null>(null)
const submitting = ref(false)

const defaultFormState = (): MedicationDto => ({
	medication_dci_id: 0,
	medication_form_id: 0,
	medication_route_id: 0,
	brand: '',
	code: '',
	dose: '',
	is_active: false,
})

const form = ref<MedicationDto>(defaultFormState())
const formErrors = ref<Record<string, string>>({})

function resetForm() {
	form.value = defaultFormState()
	formErrors.value = {}
}

function populateForm(medication: MedicationRecord) {
	form.value = {
		medication_dci_id: medication.medication_dci_id,
		medication_form_id: medication.medication_form_id,
		medication_route_id: medication.medication_route_id,
		brand: medication.brand?.name ?? '',
		code: medication.code ?? '',
		dose: medication.dose ?? '',
		is_active: medication.is_active ?? true,
	}
	formErrors.value = {}
}

function validateForm() {
	formErrors.value = {}

	if (!form.value.brand.trim()) {
		formErrors.value.brand = 'La marque est obligatoire.'
	}

	return Object.keys(formErrors.value).length === 0
}

function submitSearch() {
	const normalizedSearch = tableSearch.value.trim()

	fetchMedications({
		search: normalizedSearch,
		page: 1,
	})
}

function onSearchInput(value: string) {
	tableSearch.value = value

	if (value.trim() !== '') return

	fetchMedications({
		search: '',
		page: 1,
	})
}

function openAdd() {
	router.push({ name: 'admin.medications.create' })
}

function openView(medication: MedicationRecord) {
	router.push({ name: 'admin.medications.view', params: { id: medication.id } })
}

function openEdit(medication: MedicationRecord) {
	router.push({ name: 'admin.medications.edit', params: { id: medication.id } })
}

function closeMedicationDialog() {
	medicationDialogOpen.value = false
	medicationDialogMode.value = null
	selectedMedication.value = null
	submitting.value = false
	resetForm()
}

function openDelete(medication: MedicationRecord) {
	medicationToDelete.value = medication
	deleteDialogOpen.value = true
}

async function confirmDelete() {
	if (!medicationToDelete.value) return

	deleting.value = true

	try {
		await deleteMedication(medicationToDelete.value.id)
		toast.success('Médicament supprimé.')
		deleteDialogOpen.value = false
		medicationToDelete.value = null
	} catch {
		toast.error('Une erreur est survenue.')
	} finally {
		deleting.value = false
	}
}

function openToggleStatus(medication: MedicationRecord) {
	medicationToToggle.value = medication
	statusDialogOpen.value = true
}

async function confirmToggleStatus() {
	if (!medicationToToggle.value) return

	togglingStatus.value = true

	try {
		const nextState = !medicationToToggle.value.is_active
		await toggleMedicationStatus(medicationToToggle.value.id, nextState)
		toast.success(nextState ? 'Médicament activé.' : 'Médicament désactivé.')
		statusDialogOpen.value = false
		medicationToToggle.value = null
	} catch {
		toast.error('Une erreur est survenue.')
	} finally {
		togglingStatus.value = false
	}
}

async function submitForm() {
	if (submitting.value) return
	if (!validateForm()) return

	const payload: MedicationDto = {
		medication_dci_id: form.value.medication_dci_id,
		medication_form_id: form.value.medication_form_id,
		medication_route_id: form.value.medication_route_id,
		brand: form.value.brand,
		code: form.value.code?.trim() || null,
		dose: form.value.dose.trim(),
		is_active: form.value.is_active,
		packagings: [],
	}

	submitting.value = true

	try {
		if (medicationDialogMode.value === 'create') {
			await createMedication(payload)
			toast.success('Médicament créé avec succès.')
		} else if (medicationDialogMode.value === 'edit' && selectedMedication.value) {
			await updateMedication(selectedMedication.value.id, payload)
			toast.success('Médicament mis à jour avec succès.')
		}

		await fetchMedications()
		closeMedicationDialog()
	} catch {
		toast.error('Une erreur est survenue.')
	} finally {
		submitting.value = false
	}
}

onMounted(async () => {
	tableSearch.value = query.value.search ?? ''
	await fetchMedications()
})
</script>

<template>
	<AdminWrapper title="Médicaments">
		<template #actions>
			<AdminListToolbar :search="tableSearch" placeholder="Nom, Code..."
				action-label="Ajouter un médicament" :permission="PermissionEnum.CREATE_MEDICATIONS" @update:search="onSearchInput" @search="submitSearch"
				@action="openAdd" />
		</template>

		<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
			<div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
				<div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
					<Pill class="w-4 h-4 text-slate-500" />
				</div>
				<p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
				<p class="text-xs text-muted-foreground">Total</p>
			</div>

			<div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
				<div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
					<Pill class="w-4 h-4 text-emerald-600" />
				</div>
				<p class="text-2xl font-bold leading-none text-emerald-500">{{ stats.active }}</p>
				<p class="text-xs text-muted-foreground">Actives</p>
			</div>

			<div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
				<div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950 flex items-center justify-center mb-1">
					<Pill class="w-4 h-4 text-rose-500" />
				</div>
				<p class="text-2xl font-bold leading-none text-rose-500">{{ stats.inactive }}</p>
				<p class="text-xs text-muted-foreground">Inactives</p>
			</div>
		</div>

		<div class="rounded-2xl border overflow-hidden shadow-sm">
			<Table>
				<TableHeader>
					<TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
						<TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
							Médicament
						</TableHead>
						<TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
							Code
						</TableHead>
						<TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
							Statut
						</TableHead>
						<TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
							Actions
						</TableHead>
					</TableRow>
				</TableHeader>

				<TableBody>
					<template v-if="loading">
						<TableRow v-for="i in 8" :key="i" class="animate-pulse border-b border-border/50">
							<TableCell v-for="col in 6" :key="col">
								<div class="h-4 bg-muted rounded-full"
									:style="{ width: Math.random() * 40 + 40 + '%' }" />
							</TableCell>
						</TableRow>
					</template>

					<template v-else>
						<TableRow v-for="row in medications" :key="row.id"
							class="group border-b border-border/50 hover:bg-muted/10 transition-colors">
							<TableCell>
								<div class="flex items-center gap-2">
									<div
										class="w-8 h-8 rounded-lg bg-primary/10 dark:bg-primary/90 flex items-center justify-center">
										<Pill class="w-4 h-4 text-primary dark:text-white" />
									</div>
									<div>
										<p class="text-sm font-semibold">{{ row.brand?.name || 'Marque non renseignée' }}</p>
									</div>
								</div>
							</TableCell>

							<TableCell>
								<code
									class="text-xs bg-muted px-2 py-0.5 rounded font-mono text-muted-foreground">{{ row.code }}</code>
							</TableCell>

							<TableCell>
								<div class="flex items-center gap-2">
									<Switch :model-value="row.is_active"
										@update:model-value="() => openToggleStatus(row)" />
									<span class="text-xs font-medium"
										:class="row.is_active ? 'text-emerald-500' : 'text-muted-foreground'">
										{{ row.is_active ? 'Active' : 'Inactive' }}
									</span>
								</div>
							</TableCell>

							<TableCell>
								<div class="flex items-center gap-0.5">
									<Button v-if="auth.can(PermissionEnum.VIEW_MEDICATIONS)" variant="ghost" size="icon"
										class="h-8 w-8" @click="openView(row)" title="Voir">
										<Eye class="w-3.5 h-3.5" />
									</Button>

									<Button v-if="auth.can(PermissionEnum.UPDATE_MEDICATIONS)" variant="ghost"
										size="icon" class="h-8 w-8" @click="openEdit(row)" title="Modifier">
										<Pencil class="w-3.5 h-3.5" />
									</Button>

									<Button v-if="auth.can(PermissionEnum.DELETE_MEDICATIONS)" variant="ghost"
										size="icon"
										class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
										@click="openDelete(row)" title="Supprimer">
										<Trash class="w-3.5 h-3.5" />
									</Button>
								</div>
							</TableCell>
						</TableRow>

						<TableRow v-if="medications.length === 0">
							<TableCell :colspan="4" class="text-center py-4 text-muted-foreground">
								<div class="flex flex-col items-center gap-2">
									<div class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center">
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

		<AdminServerPagination :total="meta?.total ?? 0" :current-page="meta?.current_page ?? 1"
			:last-page="meta?.last_page ?? 1" :per-page="meta?.per_page ?? 10"
			@page-change="(page) => fetchMedications({ page })"
			@per-page-change="(perPage) => fetchMedications({ per_page: perPage, page: 1 })" />
	</AdminWrapper>

	<!-- Dialog unique : create / edit / view -->
	<Dialog v-model:open="medicationDialogOpen">
		<DialogContent class="max-w-4xl w-full max-h-[90vh] overflow-y-auto">
			<DialogHeader>
				<DialogTitle class="text-base">
					{{ medicationDialogMode === 'create'
						? 'Nouveau médicament'
						: medicationDialogMode === 'edit'
							? 'Modifier le médicament'
							: 'Détails du médicament'
					}}
				</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					{{ medicationDialogMode === 'view'
						? 'Consultez les informations du médicament.'
						: 'Renseignez les informations du médicament.' }}
				</DialogDescription>
			</DialogHeader>

			<template v-if="medicationDialogMode === 'view'">
				<div class="space-y-4">
					<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
						<Pill class="w-4 h-4 mt-1 text-muted-foreground" />
						<div>
							<p class="text-xs text-muted-foreground">Marque</p>
							<p class="text-sm font-semibold">{{ selectedMedication?.brand?.name || '—' }}</p>
						</div>
					</div>
					<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
						<Hash class="w-4 h-4 mt-1 text-muted-foreground" />
						<div>
							<p class="text-xs text-muted-foreground">Code</p>
							<p class="text-sm font-semibold">{{ selectedMedication?.code || '—' }}</p>
						</div>
					</div>
					<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
						<ToggleRight class="w-4 h-4 mt-1 text-muted-foreground" />
						<div>
							<p class="text-xs text-muted-foreground">Statut</p>
							<p class="text-sm font-semibold"
								:class="selectedMedication?.is_active ? 'text-emerald-500' : 'text-destructive'">{{
									selectedMedication?.is_active ? 'Actif' : 'Inactif' }}</p>
						</div>
					</div>
				</div>
			</template>

			<template v-else>
				<div class="space-y-6">
					<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
						<Field class="md:col-span-2">
							<FieldLabel>Code</FieldLabel>
							<Input :model-value="form.code ?? ''" placeholder="Code du médicament" @update:model-value="(value) => (form.code = String(value))" />
							<FieldError v-if="formErrors.code">{{ formErrors.code }}</FieldError>
							<FieldError v-else-if="validationErrors?.code?.[0]">{{ validationErrors.code[0] }}
							</FieldError>
						</Field>

						<Field class="md:col-span-2">
							<FieldLabel>Marque
								<span class="text-destructive text-xs">*</span>
							</FieldLabel>
							<Input v-model="form.brand" placeholder="Nom de la marque" />
							<FieldError v-if="formErrors.brand">{{ formErrors.brand }}</FieldError>
							<FieldError v-else-if="validationErrors?.brand?.[0]">{{ validationErrors.brand[0] }}
							</FieldError>
						</Field>

						<Field>
							<FieldLabel>Statut</FieldLabel>
							<div class="h-10 px-3 rounded-xl border flex items-center justify-between">
								<span class="text-sm text-muted-foreground">
									{{ form.is_active ? 'Actif' : 'Inactif' }}
								</span>
								<Switch v-model="form.is_active" />
							</div>
						</Field>
					</div>

					<div class="flex items-center justify-between gap-3 pt-2">
						<Button variant="outline" type="button" class="gap-2" @click="closeMedicationDialog">
							<ChevronLeft class="w-4 h-4" />
							Retour
						</Button>

						<Button class="gap-2" :disabled="submitting" @click="submitForm">
							<template v-if="submitting">
								<Spinner class="w-4 h-4 text-white" />
								{{ medicationDialogMode === 'create' ? 'Création en cours...' : 'Envoi en cours...' }}
							</template>
							<template v-else>
								<Save class="w-4 h-4" />
								{{ medicationDialogMode === 'create'
									? 'Créer le médicament'
									: 'Enregistrer les modifications' }}
							</template>
						</Button>
					</div>
				</div>
			</template>
		</DialogContent>
	</Dialog>

	<Dialog v-model:open="deleteDialogOpen">
		<DialogContent class="max-w-sm">
			<DialogHeader>
				<DialogTitle class="text-base">Supprimer ce médicament ?</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					Vous êtes sur le point de supprimer
					<span class="font-semibold text-foreground">{{ medicationToDelete?.brand?.name }}</span>.
					Cette action est irréversible.
				</DialogDescription>
			</DialogHeader>
			<DialogFooter class="gap-2 mt-2">
				<Button variant="outline" class="flex-1" @click="deleteDialogOpen = false">Annuler</Button>
				<Button variant="destructive" class="flex-1 gap-2" @click="confirmDelete" :disabled="deleting">
					<span v-if="deleting">Suppression...</span>
					<span v-else>Supprimer</span>
				</Button>
			</DialogFooter>
		</DialogContent>
	</Dialog>

	<Dialog v-model:open="statusDialogOpen">
		<DialogContent class="sm:max-w-sm">
			<DialogHeader>
				<DialogTitle class="text-base">
					{{ medicationToToggle?.is_active ? 'Désactiver ce médicament ?' : 'Activer ce médicament ?' }}
				</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					Confirmez la mise à jour du statut pour
					<span class="font-semibold text-foreground">{{ medicationToToggle?.brand?.name }}</span>.
				</DialogDescription>
			</DialogHeader>
			<DialogFooter class="gap-2 mt-2">
				<Button variant="outline" class="flex-1" @click="statusDialogOpen = false">Annuler</Button>
				<Button class="flex-1 gap-2" @click="confirmToggleStatus" :disabled="togglingStatus">
					<span v-if="togglingStatus">Traitement...</span>
					<span v-else>{{ medicationToToggle?.is_active ? 'Désactiver' : 'Activer' }}</span>
				</Button>
			</DialogFooter>
		</DialogContent>
	</Dialog>
</template>