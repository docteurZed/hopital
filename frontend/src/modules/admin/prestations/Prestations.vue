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
	Select,
	SelectContent,
	SelectItem,
	SelectTrigger,
	SelectValue,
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
	Layers,
	LayersPlus,
	Pencil,
	Save,
	Search,
	Text,
	Trash,
	Layers2,
	ToggleRight,
	Logs,
} from 'lucide-vue-next'
import { usePrestations } from '@/composables'
import { PrestationType, type Prestations as PrestationRecord, type PrestationDto, PermissionEnum } from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'
import router from '@/router'

const auth = useAuthStore()

const {
	prestations,
	loading,
	fetchPrestations,
	deletePrestation,
	togglePrestationStatus,
	meta,
	stats,
	query
} = usePrestations()

// ------- Table state -------
const tableSearch = ref('')

// ------- Delete dialog -------
const deleteDialogOpen = ref(false)
const prestationToDelete = ref<PrestationRecord | null>(null)
const deleting = ref(false)

// ------- Status toggle dialog -------
const statusDialogOpen = ref(false)
const prestationToToggle = ref<PrestationRecord | null>(null)
const togglingStatus = ref(false)

// ------- Create / Edit / View dialog -------
const prestationDialogOpen = ref(false)
const selectedPrestation = ref<PrestationRecord | null>(null)

function typeLabel(type: string | null | undefined) {
	if (type === 'consultation') return 'Consultation'
	if (type === 'laboratoire') return 'Laboratoire'
	if (type === 'imagerie') return 'Imagerie'
	if (type === 'soin') return 'Soin'
	if (type === 'hospitalisation') return 'Hospitalisation'
	if (type === 'chirurgie') return 'Chirurgie'
	if (type === 'autre') return 'Autre'
	return 'Non renseigné'
}

function submitSearch() {
	const normalizedSearch = tableSearch.value.trim()

	fetchPrestations({
		search: normalizedSearch,
		page: 1,
	})
}

function onSearchInput(value: string) {
	tableSearch.value = value

	if (value.trim() !== '') return

	fetchPrestations({
		search: '',
		page: 1,
	})
}

function openAdd() {
	router.push({ name: 'admin.prestations.create' })
}

function openView(prestation: PrestationRecord) {
	selectedPrestation.value = prestation
	prestationDialogOpen.value = true
}

function openEdit(prestation: PrestationRecord) {
	router.push({ name: 'admin.prestations.edit', params: { id: prestation.id } })
}

function closePrestationDialog() {
	prestationDialogOpen.value = false
	selectedPrestation.value = null
}

function openDelete(prestation: PrestationRecord) {
	prestationToDelete.value = prestation
	deleteDialogOpen.value = true
}

async function confirmDelete() {
	if (!prestationToDelete.value) return

	deleting.value = true

	try {
		await deletePrestation(prestationToDelete.value.id)
		toast.success('Prestation supprimée.')
		deleteDialogOpen.value = false
		prestationToDelete.value = null
	} catch {
		toast.error('Une erreur est survenue.')
	} finally {
		deleting.value = false
	}
}

function openToggleStatus(prestation: PrestationRecord) {
	if (!prestation.has_price && !prestation.is_active) {
		toast.error('Impossible d\'activer une prestation sans tarif.')
		return
	}

	prestationToToggle.value = prestation
	statusDialogOpen.value = true
}

async function confirmToggleStatus() {
	if (!prestationToToggle.value) return

	togglingStatus.value = true

	try {
		const nextState = !prestationToToggle.value.is_active
		await togglePrestationStatus(prestationToToggle.value.id, nextState)
		toast.success(nextState ? 'Prestation activée.' : 'Prestation désactivée.')
		statusDialogOpen.value = false
		prestationToToggle.value = null
	} catch {
		toast.error('Une erreur est survenue.')
	} finally {
		togglingStatus.value = false
	}
}

onMounted(async () => {
	tableSearch.value = query.value.search ?? ''
	await fetchPrestations()
})
</script>

<template>
	<AdminWrapper title="Prestations">
		<template #actions>
			<AdminListToolbar :search="tableSearch" placeholder="Nom, Code, Type..."
				action-label="Ajouter une prestation" @update:search="onSearchInput" @search="submitSearch"
				@action="openAdd" />
		</template>

		<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
			<div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
				<div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
					<Layers class="w-4 h-4 text-slate-500" />
				</div>
				<p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
				<p class="text-xs text-muted-foreground">Total</p>
			</div>

			<div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
				<div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
					<LayersPlus class="w-4 h-4 text-emerald-600" />
				</div>
				<p class="text-2xl font-bold leading-none text-emerald-500">{{ stats.active }}</p>
				<p class="text-xs text-muted-foreground">Actives</p>
			</div>

			<div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
				<div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950 flex items-center justify-center mb-1">
					<Layers2 class="w-4 h-4 text-rose-500" />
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
							Prestation
						</TableHead>
						<TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
							Code
						</TableHead>
						<TableHead class="text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3">
							Type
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
						<TableRow v-for="row in prestations" :key="row.id"
							class="group border-b border-border/50 hover:bg-muted/10 transition-colors">
							<TableCell>
								<div class="flex items-center gap-2">
									<div
										class="w-8 h-8 rounded-lg bg-primary/10 dark:bg-primary/90 flex items-center justify-center">
										<Layers class="w-4 h-4 text-primary dark:text-white" />
									</div>
									<div>
										<p class="text-sm font-semibold">{{ row.name }}</p>
									</div>
								</div>
							</TableCell>

							<TableCell>
								<code
									class="text-xs bg-muted px-2 py-0.5 rounded font-mono text-muted-foreground">{{ row.code }}</code>
							</TableCell>

							<TableCell class="text-sm text-muted-foreground">{{ typeLabel(row.type) }}</TableCell>

							<TableCell>
								<div class="flex items-center gap-2">
									<Switch :model-value="row.is_active"
										:disabled="!row.has_price && !row.is_active"
										@update:model-value="() => openToggleStatus(row)" />
									<span class="text-xs font-medium"
										:class="row.is_active ? 'text-emerald-500' : 'text-muted-foreground'">
										{{ row.is_active ? 'Active' : 'Inactive' }}
									</span>
									<span v-if="!row.has_price && !row.is_active" class="text-[11px] text-amber-600">
										Tarif requis
									</span>
								</div>
							</TableCell>

							<TableCell>
								<div class="flex items-center gap-0.5">
									<Button v-if="auth.can(PermissionEnum.VIEW_PRESTATIONS)" variant="ghost" size="icon"
										class="h-8 w-8" @click="openView(row)" title="Voir">
										<Eye class="w-3.5 h-3.5" />
									</Button>

									<Button v-if="auth.can(PermissionEnum.UPDATE_PRESTATIONS)" variant="ghost"
										size="icon" class="h-8 w-8" @click="openEdit(row)" title="Modifier">
										<Pencil class="w-3.5 h-3.5" />
									</Button>

									<Button v-if="auth.can(PermissionEnum.DELETE_PRESTATIONS)" variant="ghost"
										size="icon"
										class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
										@click="openDelete(row)" title="Supprimer">
										<Trash class="w-3.5 h-3.5" />
									</Button>
								</div>
							</TableCell>
						</TableRow>

						<TableRow v-if="prestations.length === 0">
							<TableCell :colspan="5" class="text-center py-4 text-muted-foreground">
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
			@page-change="(page) => fetchPrestations({ page })"
			@per-page-change="(perPage) => fetchPrestations({ per_page: perPage, page: 1 })" />
	</AdminWrapper>

	<!-- Dialog unique : create / edit / view -->
	<Dialog v-model:open="prestationDialogOpen">
		<DialogContent class="sm:max-w-3xl w-full max-h-[90vh] overflow-y-auto">
			<DialogHeader>
				<DialogTitle class="text-base">
					Details de la prestation
				</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					Consultez les informations de la prestation.
				</DialogDescription>
			</DialogHeader>

			<div class="space-y-4">
				<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
					<Layers class="w-4 h-4 mt-1 text-muted-foreground" />
					<div>
						<p class="text-xs text-muted-foreground">Nom</p>
						<p class="text-sm font-semibold">{{ selectedPrestation?.name || '—' }}</p>
					</div>
				</div>
				<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
					<Hash class="w-4 h-4 mt-1 text-muted-foreground" />
					<div>
						<p class="text-xs text-muted-foreground">Code</p>
						<p class="text-sm font-semibold">{{ selectedPrestation?.code || '—' }}</p>
					</div>
				</div>
				<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
					<Logs class="w-4 h-4 mt-1 text-muted-foreground" />
					<div>
						<p class="text-xs text-muted-foreground">Type</p>
						<p class="text-sm font-semibold">{{ typeLabel(selectedPrestation?.type) }}</p>
					</div>
				</div>
				<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
					<ToggleRight class="w-4 h-4 mt-1 text-muted-foreground" />
					<div>
						<p class="text-xs text-muted-foreground">Statut</p>
						<p class="text-sm font-semibold"
							:class="selectedPrestation?.is_active ? 'text-emerald-500' : 'text-destructive'">{{
								selectedPrestation?.is_active ? 'Actif' : 'Inactif' }}</p>
					</div>
				</div>
				<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
					<Text class="w-4 h-4 mt-1 text-muted-foreground" />
					<div>
						<p class="text-xs text-muted-foreground">Description</p>
						<p class="text-sm font-semibold" :class="!selectedPrestation?.description ? 'italic' : ''">
							{{ selectedPrestation?.description || 'Aucune description' }}</p>
					</div>
				</div>
				<div class="rounded-xl border bg-card p-4 flex items-start gap-3">
					<Layers class="w-4 h-4 mt-1 text-muted-foreground" />
					<div class="flex-1 min-w-0">
						<p class="text-xs text-muted-foreground">Unités contenant la prestation</p>
						<ul v-if="selectedPrestation?.units?.length" class="mt-1.5 list-disc grid grid-cols-2 gap-4">
							<li v-for="prestation in selectedPrestation.units" :key="prestation.id"
								class="text-xs font-medium text-foreground">
								{{ prestation.name }}
							</li>
						</ul>
						<p v-else class="text-sm font-semibold italic text-muted-foreground">Aucune unité</p>
					</div>
				</div>
			</div>
		</DialogContent>
	</Dialog>

	<Dialog v-model:open="deleteDialogOpen">
		<DialogContent class="max-w-sm">
			<DialogHeader>
				<DialogTitle class="text-base">Supprimer cette prestation ?</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					Vous êtes sur le point de supprimer
					<span class="font-semibold text-foreground">{{ prestationToDelete?.name }}</span>.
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
		<DialogContent class="max-w-sm">
			<DialogHeader>
				<DialogTitle class="text-base">
					{{ prestationToToggle?.is_active ? 'Desactiver cette prestation ?' : 'Activer cette prestation ?' }}
				</DialogTitle>
				<DialogDescription class="text-sm leading-relaxed">
					Confirmez la mise a jour du statut pour
					<span class="font-semibold text-foreground">{{ prestationToToggle?.name }}</span>.
				</DialogDescription>
			</DialogHeader>
			<DialogFooter class="gap-2 mt-2">
				<Button variant="outline" class="flex-1" @click="statusDialogOpen = false">Annuler</Button>
				<Button class="flex-1 gap-2" @click="confirmToggleStatus" :disabled="togglingStatus">
					<span v-if="togglingStatus">Traitement...</span>
					<span v-else>{{ prestationToToggle?.is_active ? 'Desactiver' : 'Activer' }}</span>
				</Button>
			</DialogFooter>
		</DialogContent>
	</Dialog>
</template>