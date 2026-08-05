<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldError, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { Pencil, Plus, Trash } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const router = useRouter()
const route = useRoute()
const medicationId = computed(() => route.params.medicationId)

const medication = ref<any>(null)
const prices = ref<any[]>([])
const loading = ref(false)
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })

const priceDialogOpen = ref(false)
const priceMode = ref<'create' | 'edit' | 'view' | null>(null)
const selectedPrice = ref<any>(null)
const submitting = ref(false)

const form = ref({
    medication_strength_id: '',
    unit_id: '',
    purchase_price: '',
    selling_price: '',
    insurance_price: '',
    effective_from: '',
    effective_to: '',
    is_active: true,
})

const formErrors = ref<Record<string, string>>({})
const strengths = ref<any[]>([])
const units = ref<any[]>([])

async function fetchMedication() {
    // À connecter avec le vrai service
}

async function fetchPrices(page = 1) {
    loading.value = true
    try {
        // À connecter avec le vrai service
        prices.value = []
    } finally {
        loading.value = false
    }
}

function openAdd() {
    selectedPrice.value = null
    priceMode.value = 'create'
    form.value = {
        medication_strength_id: '',
        unit_id: '',
        purchase_price: '',
        selling_price: '',
        insurance_price: '',
        effective_from: '',
        effective_to: '',
        is_active: true,
    }
    formErrors.value = {}
    priceDialogOpen.value = true
}

function openEdit(price: any) {
    selectedPrice.value = price
    priceMode.value = 'edit'
    form.value = { ...price }
    formErrors.value = {}
    priceDialogOpen.value = true
}

function openView(price: any) {
    selectedPrice.value = price
    priceMode.value = 'view'
    priceDialogOpen.value = true
}

function closePriceDialog() {
    priceDialogOpen.value = false
    priceMode.value = null
}

async function submitForm() {
    if (submitting.value) return
    submitting.value = true
    try {
        // À connecter avec le vrai service
        toast.success(priceMode.value === 'create' ? 'Tarif ajouté.' : 'Tarif mis à jour.')
        await fetchPrices()
        closePriceDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(async () => {
    await fetchMedication()
    await fetchPrices()
})
</script>

<template>
    <AdminWrapper :title="`Tarification - ${medication?.name || 'Chargement...'}`">
        <template #actions>
            <Button @click="router.back()" variant="outline">Retour</Button>
            <Button @click="openAdd" size="sm"><Plus class="w-4 h-4 mr-2" /> Ajouter</Button>
        </template>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead>Dosage</TableHead>
                        <TableHead>Unité</TableHead>
                        <TableHead>Prix achat</TableHead>
                        <TableHead>Prix vente</TableHead>
                        <TableHead>Période</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="price in prices" :key="price.id" class="border-b hover:bg-muted/10">
                        <TableCell class="font-medium">{{ price.strength?.strength }}</TableCell>
                        <TableCell>{{ price.unit?.name || '—' }}</TableCell>
                        <TableCell class="text-sm"><span class="text-emerald-600">{{ price.purchase_price }}</span></TableCell>
                        <TableCell class="text-sm font-semibold"><span class="text-blue-600">{{ price.selling_price }}</span></TableCell>
                        <TableCell class="text-xs text-muted-foreground">
                            {{ price.effective_from ? new Date(price.effective_from).toLocaleDateString('fr') : 'Depuis' }} - {{ price.effective_to ? new Date(price.effective_to).toLocaleDateString('fr') : 'Infini' }}
                        </TableCell>
                        <TableCell class="space-x-2">
                            <Button size="sm" variant="outline" @click="openView(price)">Voir</Button>
                            <Button size="sm" variant="outline" @click="openEdit(price)"><Pencil class="w-4 h-4" /></Button>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="prices.length === 0">
                        <TableCell colspan="6" class="text-center text-muted-foreground py-8">Aucun tarif.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Dialog v-model:open="priceDialogOpen">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{ priceMode === 'create' ? 'Ajouter un tarif' : priceMode === 'edit' ? 'Modifier le tarif' : 'Détails du tarif' }}</DialogTitle>
                </DialogHeader>
                <div v-if="priceMode !== 'view'" class="grid grid-cols-2 gap-4">
                    <Field>
                        <FieldLabel>Dosage</FieldLabel>
                        <Select v-model="form.medication_strength_id">
                            <SelectTrigger>
                                <SelectValue placeholder="Sélectionner..." />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="s in strengths" :key="s.id" :value="s.id">{{ s.strength }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                    <Field>
                        <FieldLabel>Unité</FieldLabel>
                        <Select v-model="form.unit_id">
                            <SelectTrigger>
                                <SelectValue placeholder="Sélectionner..." />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="u in units" :key="u.id" :value="u.id">{{ u.name }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                    <Field>
                        <FieldLabel>Prix achat</FieldLabel>
                        <Input v-model="form.purchase_price" type="number" step="0.01" placeholder="0.00" />
                    </Field>
                    <Field>
                        <FieldLabel>Prix vente</FieldLabel>
                        <Input v-model="form.selling_price" type="number" step="0.01" placeholder="0.00" />
                    </Field>
                    <Field>
                        <FieldLabel>Prix assurance</FieldLabel>
                        <Input v-model="form.insurance_price" type="number" step="0.01" placeholder="Optionnel" />
                    </Field>
                    <div />
                    <Field>
                        <FieldLabel>Valide à partir du</FieldLabel>
                        <Input v-model="form.effective_from" type="date" />
                    </Field>
                    <Field>
                        <FieldLabel>Valide jusqu'au</FieldLabel>
                        <Input v-model="form.effective_to" type="date" />
                    </Field>
                </div>
                <div v-else class="space-y-2">
                    <div>
                        <p class="text-xs text-muted-foreground">Dosage</p>
                        <p class="font-semibold">{{ selectedPrice?.strength?.strength }}</p>
                    </div>
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <p class="text-xs text-muted-foreground">Prix achat</p>
                            <p class="font-semibold">{{ selectedPrice?.purchase_price }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Prix vente</p>
                            <p class="font-semibold">{{ selectedPrice?.selling_price }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Prix assurance</p>
                            <p class="font-semibold">{{ selectedPrice?.insurance_price || '—' }}</p>
                        </div>
                    </div>
                </div>
                <DialogFooter v-if="priceMode !== 'view'">
                    <Button variant="outline" @click="closePriceDialog">Annuler</Button>
                    <Button :disabled="submitting" @click="submitForm">Enregistrer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
