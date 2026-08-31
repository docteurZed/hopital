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
	Save,
	Search,
	Shield,
	ShieldAlert,
	ShieldCheck,
	ShieldX,
	Text,
	ToggleRight,
	Trash,
} from 'lucide-vue-next'
import { useInsurances } from '@/composables'
import { type Insurances as InsuranceRecord, type InsuranceDto, PermissionEnum } from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'

const auth = useAuthStore()

const {
	insurances,
	loading,
	fetchInsurances,
	createInsurance,
	updateInsurance,
	deleteInsurance,
	toggleInsuranceStatus,
	validationErrors,
	meta,
	stats,
	query
} = useInsurances()

// ------- Table state -------
const tableSearch = ref('')

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const insuranceToDelete = ref<InsuranceRecord | null>(null)
const deleting = ref(false)

// ------- Status toggle dialog -------
const statusDialogOpen = ref(false)
const insuranceToToggle = ref<InsuranceRecord | null>(null)
const togglingStatus = ref(false)

// ------- Create / Edit / View dialog -------
const insuranceDialogOpen = ref(false)
const insuranceDialogMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedInsurance = ref<InsuranceRecord | null>(null)
const submitting = ref(false)

const defaultFormState = (): InsuranceDto => ({
	code: '',
	name: '',
	phone: '',
	address: '',
	is_active: true,
})

const form = ref<InsuranceDto>(defaultFormState())
const formErrors = ref<Record<string, string>>({})

function resetForm() {
	form.value = defaultFormState()
	formErrors.value = {}
}

function populateForm(insurance: InsuranceRecord) {
	form.value = {
		code: insurance.code ?? '',
		name: insurance.name ?? '',
		phone: insurance.phone ?? '',
		address: insurance.address ?? '',
		is_active: insurance.is_active ?? true,
	}
	formErrors.value = {}
}

function validateForm() {
	formErrors.value = {}

	if (!form.value.name.trim()) {
		formErrors.value.name = 'Le nom est obligatoire.'
	} else if (form.value.name.trim().length > 255) {
		formErrors.value.name = 'Le nom ne doit pas dépasser 255 caractères.'
	}

	if (!form.value.phone.trim()) {
		formErrors.value.phone = 'Le numéro de téléphone est obligatoire.'
	}

	return Object.keys(formErrors.value).length === 0
}

function submitSearch() {
	const normalizedSearch = tableSearch.value.trim()

	fetchInsurances({
		search: normalizedSearch,
		page: 1,
	})
}

function onSearchInput(value: string) {
	tableSearch.value = value

	if (value.trim() !== '') return

	fetchInsurances({
		search: '',
		page: 1,
	})
}

function openAdd() {
	selectedInsurance.value = null
	insuranceDialogMode.value = 'create'
	resetForm()
	insuranceDialogOpen.value = true
}

function openView(insurance: InsuranceRecord) {
	selectedInsurance.value = insurance
	insuranceDialogMode.value = 'view'
	insuranceDialogOpen.value = true
}

function openEdit(insurance: InsuranceRecord) {
	selectedInsurance.value = insurance
	insuranceDialogMode.value = 'edit'
	populateForm(insurance)
	insuranceDialogOpen.value = true
}

function closeInsuranceDialog() {
	insuranceDialogOpen.value = false
	insuranceDialogMode.value = null
	selectedInsurance.value = null
	submitting.value = false
	resetForm()
}

function openDelete(insurance: InsuranceRecord) {
	insuranceToDelete.value = insurance
	deleteDialogOpen.value = true
}

async function confirmDelete() {
	if (!insuranceToDelete.value) return

	deleting.value = true

	try {
		await deleteInsurance(insuranceToDelete.value.id)
		toast.success('Assurance supprimée.')
		deleteDialogOpen.value = false
		insuranceToDelete.value = null
	} catch {
		toast.error('Une erreur est survenue.')
	} finally {
		deleting.value = false
	}
}

function openToggleStatus(insurance: InsuranceRecord) {
	insuranceToToggle.value = insurance
	statusDialogOpen.value = true
}

async function confirmToggleStatus() {
	if (!insuranceToToggle.value) return

	togglingStatus.value = true

	try {
		const nextState = !insuranceToToggle.value.is_active
		await toggleInsuranceStatus(insuranceToToggle.value.id, nextState)
		toast.success(nextState ? 'Assurance activée.' : 'Assurance désactivée.')
		statusDialogOpen.value = false
		insuranceToToggle.value = null
	} catch {
		toast.error('Une erreur est survenue.')
	} finally {
		togglingStatus.value = false
	}
}

async function submitForm() {
	if (submitting.value) return
	if (!validateForm()) return

	const payload: InsuranceDto = {
		code: form.value.code.trim(),
		name: form.value.name.trim(),
		phone: form.value.phone.trim() || '',
		address: form.value.address.trim() || '',
		is_active: form.value.is_active,
	}

	submitting.value = true

	try {
		if (insuranceDialogMode.value === 'create') {
			await createInsurance(payload)
			toast.success('Assurance créée avec succès.')
		} else if (insuranceDialogMode.value === 'edit' && selectedInsurance.value) {
			await updateInsurance(selectedInsurance.value.id, payload)
			toast.success('Assurance mise à jour avec succès.')
		}

		await fetchInsurances()
		closeInsuranceDialog()
	} catch {
		toast.error('Une erreur est survenue.')
	} finally {
		submitting.value = false
	}
}

onMounted(async () => {
	tableSearch.value = query.value.search ?? ''
	await fetchInsurances()
})
</script>

<template>
	<AdminWrapper title="Assurances">
		<template #actions>
			<AdminListToolbar :search="tableSearch" placeholder="Nom, Code, Numéro..."
				action-label="Ajouter une assurance" :permission="PermissionEnum.CREATE_INSURANCES" @update:search="onSearchInput" @search="submitSearch"
				@action="openAdd" />
		</template>

		<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
			<div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
				<div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
					<ShieldAlert class="w-4 h-4 text-slate-500" />
				</div>
				<p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
				<p class="text-xs text-muted-foreground">Total</p>
			</div>

			<div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
				<div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
					<ShieldCheck class="w-4 h-4 text-emerald-600" />
				</div>
				<p class="text-2xl font-bold leading-none text-emerald-500">{{ stats.active }}</p>
				<p class="text-xs text-muted-foreground">Actives</p>
			</div>

			<div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
				<div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950 flex items-center justify-center mb-1">
					<ShieldX class="w-4 h-4 text-rose-500" />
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
							Assurance
						</TableHead>
						<TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
							Numéro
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
						<TableRow v-for="row in insurances" :key="row.id"
							class="group border-b border-border/50 hover:bg-muted/10 transition-colors">
							<TableCell>
								<div class="flex items-center gap-2">
									<div
										class="w-8 h-8 rounded-lg bg-primary/10 dark:bg-primary/90 flex items-center justify-center">
										<Shield class="w-4 h-4 text-primary dark:text-white" />
									</div>
									<div>
										<p class="text-sm font-semibold">{{ row.name }}</p>
										<p class="text-[10px] text-muted-foreground">
                                            <code class="bg-muted px-1.5 py-0.5 rounded font-mono">
                                                {{ row.code }}
                                            </code>
                                        </p>
									</div>
								</div>
							</TableCell>

							<TableCell class="text-sm text-muted-foreground">{{ row.phone }}</TableCell>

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
									<Button v-if="auth.can(PermissionEnum.VIEW_INSURANCES)" variant="ghost" size="icon"
										class="h-8 w-8" @click="openView(row)" title="Voir">
										<Eye class="w-3.5 h-3.5" />
									</Button>

									<Button v-if="auth.can(PermissionEnum.UPDATE_INSURANCES)" variant="ghost"
										size="icon" class="h-8 w-8" @click="openEdit(row)" title="Modifier">
										<Pencil class="w-3.5 h-3.5" />
									</Button>

									<Button v-if="auth.can(PermissionEnum.DELETE_INSURANCES)" variant="ghost"
										size="icon"
										class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
										@click="openDelete(row)" title="Supprimer">
										<Trash class="w-3.5 h-3.5" />
									</Button>
								</div>
							</TableCell>
						</TableRow>

						<TableRow v-if="insurances.length === 0">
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
			@page-change="(page) => fetchInsurances({ page })"
			@per-page-change="(perPage) => fetchInsurances({ per_page: perPage, page: 1 })" />
	</AdminWrapper>

	<!-- Dialog unique : create / edit / view -->
	<Dialog v-model:open="insuranceDialogOpen">
		<DialogContent class="sm:max-w-3xl w-full max-h-[90vh] overflow-y-auto">
			<DialogHeader>
				<DialogTitle class="text-base">
					{{ insuranceDialogMode === 'create'
						? 'Nouvelle assurance'
						: insuranceDialogMode === 'edit'
							? 'Modifier l\'assurance'
							: 'Details de l\'assurance'
					}}
				</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					{{ insuranceDialogMode === 'view'
						? 'Consultez les informations de l\'assurance.'
						: 'Renseignez les informations de l\'assurance.' }}
				</DialogDescription>
			</DialogHeader>

			<template v-if="insuranceDialogMode === 'view'">
				<div class="space-y-4">
					<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
						<Shield class="w-4 h-4 mt-1 text-muted-foreground" />
						<div>
							<p class="text-xs text-muted-foreground">Nom</p>
							<p class="text-sm font-semibold">{{ selectedInsurance?.name || '—' }}</p>
						</div>
					</div>
					<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
						<Hash class="w-4 h-4 mt-1 text-muted-foreground" />
						<div>
							<p class="text-xs text-muted-foreground">Code</p>
							<p class="text-sm font-semibold">{{ selectedInsurance?.code || '—' }}</p>
						</div>
					</div>
					<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
						<Phone class="w-4 h-4 mt-1 text-muted-foreground" />
						<div>
							<p class="text-xs text-muted-foreground">Numéro de téléphone</p>
							<p class="text-sm font-semibold">{{ selectedInsurance?.phone || '—' }}</p>
						</div>
					</div>
					<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
						<ToggleRight class="w-4 h-4 mt-1 text-muted-foreground" />
						<div>
							<p class="text-xs text-muted-foreground">Statut</p>
							<p class="text-sm font-semibold"
								:class="selectedInsurance?.is_active ? 'text-emerald-500' : 'text-destructive'">{{
									selectedInsurance?.is_active ? 'Actif' : 'Inactif' }}</p>
						</div>
					</div>
					<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
						<Text class="w-4 h-4 mt-1 text-muted-foreground" />
						<div>
							<p class="text-xs text-muted-foreground">Adresse</p>
							<p class="text-sm font-semibold" :class="!selectedInsurance?.address ? 'italic' : ''">{{
								selectedInsurance?.address || 'Aucune adresse' }}</p>
						</div>
					</div>
				</div>
			</template>

			<template v-else>
				<div class="space-y-6">
					<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
						<Field class="md:col-span-2">
							<FieldLabel>Code</FieldLabel>
							<Input v-model="form.code" placeholder="Code de la prestation" />
							<FieldError v-if="formErrors.code">{{ formErrors.code }}</FieldError>
							<FieldError v-else-if="validationErrors?.code?.[0]">{{ validationErrors.code[0] }}
							</FieldError>
						</Field>

						<Field class="md:col-span-2">
							<FieldLabel>Nom
								<span class="text-destructive text-xs">*</span>
							</FieldLabel>
							<Input v-model="form.name" placeholder="Nom de la prestation" />
							<FieldError v-if="formErrors.name">{{ formErrors.name }}</FieldError>
							<FieldError v-else-if="validationErrors?.name?.[0]">{{ validationErrors.name[0] }}
							</FieldError>
						</Field>

						<Field>
							<FieldLabel>
								Numéro de téléphone
								<span class="text-destructive text-xs">*</span>
							</FieldLabel>

							<Input v-model="form.phone" placeholder="Numéro de téléphone" />

							<FieldError v-if="formErrors.phone">{{ formErrors.phone }}</FieldError>
							<FieldError v-else-if="validationErrors?.phone?.[0]">{{ validationErrors.phone[0] }}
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

						<Field class="md:col-span-2">
							<FieldLabel>Adresse</FieldLabel>
							<Textarea v-model="form.address" rows="4" placeholder="Adresse de l'unite (optionnel)" />
							<FieldError v-if="validationErrors?.address?.[0]">{{ validationErrors.address[0] }}
							</FieldError>
						</Field>
					</div>

					<div class="flex items-center justify-between gap-3 pt-2">
						<Button variant="outline" type="button" class="gap-2" @click="closeInsuranceDialog">
							<ChevronLeft class="w-4 h-4" />
							Retour
						</Button>

						<Button class="gap-2" :disabled="submitting" @click="submitForm">
							<template v-if="submitting">
								<Spinner class="w-4 h-4 text-white" />
								{{ insuranceDialogMode === 'create' ? 'Création en cours...' : 'Envoi en cours...' }}
							</template>
							<template v-else>
								<Save class="w-4 h-4" />
								{{ insuranceDialogMode === 'create'
									? 'Créer l\'assurance'
									: 'Enregistrer les modifications' }}
							</template>
						</Button>
					</div>
				</div>
			</template>
		</DialogContent>
	</Dialog>

	<Dialog v-model:open="deleteDialogOpen">
		<DialogContent class="sm:max-w-sm">
			<DialogHeader>
				<DialogTitle class="text-base">Supprimer cette assurance ?</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					Vous êtes sur le point de supprimer
					<span class="font-semibold text-foreground">{{ insuranceToDelete?.name }}</span>.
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
					{{ insuranceToToggle?.is_active ? 'Désactiver cette assurance ?' : 'Activer cette assurance ?' }}
				</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					Confirmez la mise à jour du statut pour
					<span class="font-semibold text-foreground">{{ insuranceToToggle?.name }}</span>.
				</DialogDescription>
			</DialogHeader>
			<DialogFooter class="gap-2 mt-2">
				<Button variant="outline" class="flex-1" @click="statusDialogOpen = false">Annuler</Button>
				<Button class="flex-1 gap-2" @click="confirmToggleStatus" :disabled="togglingStatus">
					<span v-if="togglingStatus">Traitement...</span>
					<span v-else>{{ insuranceToToggle?.is_active ? 'Désactiver' : 'Activer' }}</span>
				</Button>
			</DialogFooter>
		</DialogContent>
	</Dialog>
</template>