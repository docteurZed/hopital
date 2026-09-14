<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { AdminWrapper } from '../components'
import { Badge, Button, Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Spinner } from '@/components'
import { HospitalizationService, UnitsService } from '@/services'
import { BedDouble, Building2, Plus, Wrench } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const units = ref<Array<{ id: number; name: string }>>([])
const rooms = ref<any[]>([])
const unitId = ref('')
const loading = ref(false)
const error = ref<string | null>(null)
const roomDialogOpen = ref(false)
const bedDialogOpen = ref(false)
const submitting = ref(false)
const roomForm = ref({ code: '', name: '', room_type: '' })
const bedForm = ref({ roomId: 0, code: '', status: 'available' as 'available' | 'maintenance' | 'inactive' })

const stats = computed(() => rooms.value.flatMap((room) => room.beds ?? []).reduce((totals, bed) => ({ ...totals, total: totals.total + 1, available: totals.available + Number(bed.status === 'available'), occupied: totals.occupied + Number(bed.status === 'occupied'), unavailable: totals.unavailable + Number(['maintenance', 'inactive'].includes(bed.status)) }), { total: 0, available: 0, occupied: 0, unavailable: 0 }))

async function loadUnits() {
    try { units.value = await UnitsService.getActiveUnits() } catch { error.value = 'Impossible de charger les unités.' }
}
async function loadRooms() {
    rooms.value = []
    error.value = null
    if (!unitId.value) return
    loading.value = true
    try { rooms.value = await HospitalizationService.getRooms(Number(unitId.value)) }
    catch { error.value = 'Impossible de charger les chambres et les lits.' }
    finally { loading.value = false }
}
function openRoomDialog() { roomForm.value = { code: '', name: '', room_type: '' }; roomDialogOpen.value = true }
function openBedDialog(roomId: number) { bedForm.value = { roomId, code: '', status: 'available' }; bedDialogOpen.value = true }
async function createRoom() {
    if (!unitId.value || !roomForm.value.code.trim()) { toast.error('Saisissez le code de la chambre.'); return }
    submitting.value = true
    try { await HospitalizationService.createRoom({ unit_id: Number(unitId.value), code: roomForm.value.code.trim(), name: roomForm.value.name || null, room_type: roomForm.value.room_type || null }); roomDialogOpen.value = false; await loadRooms(); toast.success('Chambre créée.') }
    catch (requestError: any) { toast.error(requestError?.message ?? 'Impossible de créer la chambre.') }
    finally { submitting.value = false }
}
async function createBed() {
    if (!bedForm.value.code.trim()) { toast.error('Saisissez le code du lit.'); return }
    submitting.value = true
    try { await HospitalizationService.createBed(bedForm.value.roomId, { code: bedForm.value.code.trim(), status: bedForm.value.status }); bedDialogOpen.value = false; await loadRooms(); toast.success('Lit créé.') }
    catch (requestError: any) { toast.error(requestError?.message ?? 'Impossible de créer le lit.') }
    finally { submitting.value = false }
}
async function changeBedStatus(bed: any, status: 'available' | 'maintenance' | 'inactive') {
    try { await HospitalizationService.updateBed(bed.id, { status }); await loadRooms(); toast.success('Statut du lit mis à jour.') }
    catch (requestError: any) { toast.error(requestError?.message ?? 'Impossible de modifier ce lit.') }
}
function statusLabel(status: string) { return ({ available: 'Disponible', occupied: 'Occupé', maintenance: 'Maintenance', inactive: 'Inactif' } as Record<string, string>)[status] ?? status }
watch(unitId, loadRooms)
onMounted(loadUnits)
</script>

<template>
    <AdminWrapper title="Chambres et lits">
        <template #actions><Button class="gap-2" :disabled="!unitId" @click="openRoomDialog"><Plus class="h-4 w-4" /> Ajouter une chambre</Button></template>
        <div class="space-y-5"><div class="max-w-sm"><Select v-model="unitId"><SelectTrigger><SelectValue placeholder="Choisir une unité" /></SelectTrigger><SelectContent><SelectItem v-for="unit in units" :key="unit.id" :value="String(unit.id)">{{ unit.name }}</SelectItem></SelectContent></Select></div>
            <div v-if="unitId" class="grid grid-cols-2 gap-3 sm:grid-cols-4"><div class="border p-4"><p class="text-2xl font-bold">{{ stats.total }}</p><p class="text-xs text-muted-foreground">Lits configurés</p></div><div class="border p-4"><p class="text-2xl font-bold text-emerald-600">{{ stats.available }}</p><p class="text-xs text-muted-foreground">Disponibles</p></div><div class="border p-4"><p class="text-2xl font-bold text-amber-600">{{ stats.occupied }}</p><p class="text-xs text-muted-foreground">Occupés</p></div><div class="border p-4"><p class="text-2xl font-bold text-muted-foreground">{{ stats.unavailable }}</p><p class="text-xs text-muted-foreground">Indisponibles</p></div></div>
            <div v-if="error" class="border border-destructive/40 bg-destructive/5 p-4 text-sm text-destructive">{{ error }}</div><div v-else-if="loading" class="flex items-center gap-2 border p-6 text-sm text-muted-foreground"><Spinner class="h-4 w-4" /> Chargement des chambres...</div><div v-else-if="!unitId" class="border border-dashed p-8 text-center text-sm text-muted-foreground"><Building2 class="mx-auto mb-2 h-5 w-5" /> Choisissez une unité pour gérer ses chambres.</div><div v-else-if="!rooms.length" class="border border-dashed p-8 text-center text-sm text-muted-foreground"><BedDouble class="mx-auto mb-2 h-5 w-5" /> Aucune chambre configurée pour cette unité.</div>
            <div v-else class="grid gap-4 lg:grid-cols-2"><section v-for="room in rooms" :key="room.id" class="border p-5"><div class="flex items-start justify-between gap-3"><div><h2 class="font-semibold">Chambre {{ room.code }}</h2><p class="mt-1 text-sm text-muted-foreground">{{ room.name || room.room_type || 'Type non renseigné' }}</p></div><Button variant="outline" size="sm" class="gap-1" @click="openBedDialog(room.id)"><Plus class="h-3.5 w-3.5" /> Lit</Button></div><div class="mt-4 flex flex-wrap gap-2"><div v-for="bed in room.beds" :key="bed.id" class="flex items-center gap-2 border px-3 py-2 text-sm"><BedDouble class="h-4 w-4" :class="bed.status === 'available' ? 'text-emerald-600' : bed.status === 'occupied' ? 'text-amber-600' : 'text-muted-foreground'" /><span>Lit {{ bed.code }}</span><Badge variant="outline">{{ statusLabel(bed.status) }}</Badge><Select v-if="bed.status !== 'occupied'" :model-value="bed.status" @update:model-value="(status) => changeBedStatus(bed, status as 'available' | 'maintenance' | 'inactive')"><SelectTrigger class="h-7 w-8 border-0 p-0"><Wrench class="h-3.5 w-3.5" /></SelectTrigger><SelectContent><SelectItem value="available">Disponible</SelectItem><SelectItem value="maintenance">Maintenance</SelectItem><SelectItem value="inactive">Inactif</SelectItem></SelectContent></Select></div><p v-if="!room.beds.length" class="text-sm text-muted-foreground">Aucun lit dans cette chambre.</p></div></section></div>
        </div>
        <Dialog v-model:open="roomDialogOpen"><DialogContent><DialogHeader><DialogTitle>Nouvelle chambre</DialogTitle></DialogHeader><div class="space-y-4"><Field><FieldLabel>Code</FieldLabel><Input v-model="roomForm.code" placeholder="Ex : 102" /></Field><Field><FieldLabel>Nom</FieldLabel><Input v-model="roomForm.name" placeholder="Optionnel" /></Field><Field><FieldLabel>Type</FieldLabel><Input v-model="roomForm.room_type" placeholder="Ex : Standard, isolement" /></Field></div><DialogFooter><Button variant="outline" @click="roomDialogOpen = false">Annuler</Button><Button :disabled="submitting" @click="createRoom">Créer</Button></DialogFooter></DialogContent></Dialog>
        <Dialog v-model:open="bedDialogOpen"><DialogContent><DialogHeader><DialogTitle>Nouveau lit</DialogTitle></DialogHeader><div class="space-y-4"><Field><FieldLabel>Code</FieldLabel><Input v-model="bedForm.code" placeholder="Ex : A" /></Field><Field><FieldLabel>Statut initial</FieldLabel><Select v-model="bedForm.status"><SelectTrigger><SelectValue /></SelectTrigger><SelectContent><SelectItem value="available">Disponible</SelectItem><SelectItem value="maintenance">Maintenance</SelectItem><SelectItem value="inactive">Inactif</SelectItem></SelectContent></Select></Field></div><DialogFooter><Button variant="outline" @click="bedDialogOpen = false">Annuler</Button><Button :disabled="submitting" @click="createBed">Créer</Button></DialogFooter></DialogContent></Dialog>
    </AdminWrapper>
</template>
