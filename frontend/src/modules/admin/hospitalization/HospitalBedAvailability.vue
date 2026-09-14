<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { AdminWrapper } from '../components'
import { Badge, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Spinner } from '@/components'
import { HospitalizationService, UnitsService } from '@/services'
import { BedDouble, Building2, RefreshCw } from 'lucide-vue-next'

interface Bed {
    id: number
    code: string
    status: string
    room?: { code: string; name?: string | null; room_type?: string | null } | null
}

const units = ref<Array<{ id: number; name: string; type?: string | null }>>([])
const unitId = ref('')
const beds = ref<Bed[]>([])
const loadingUnits = ref(false)
const loadingBeds = ref(false)
const error = ref<string | null>(null)

const selectedUnit = computed(() => units.value.find((unit) => unit.id === Number(unitId.value)) ?? null)
const rooms = computed(() => {
    const grouped = new Map<string, Bed[]>()
    for (const bed of beds.value) {
        const label = bed.room?.code ?? 'Chambre non renseignée'
        grouped.set(label, [...(grouped.get(label) ?? []), bed])
    }
    return [...grouped.entries()].map(([room, roomBeds]) => ({ room, beds: roomBeds }))
})

async function loadUnits() {
    loadingUnits.value = true
    error.value = null
    try {
        units.value = await UnitsService.getActiveUnits()
        if (units.value.length === 1 && units.value[0]) unitId.value = String(units.value[0].id)
    } catch {
        error.value = 'Impossible de charger les unités.'
    } finally {
        loadingUnits.value = false
    }
}

async function loadBeds() {
    beds.value = []
    error.value = null
    if (!unitId.value) return
    loadingBeds.value = true
    try {
        beds.value = await HospitalizationService.availableBeds(Number(unitId.value))
    } catch {
        error.value = 'Impossible de charger les lits disponibles.'
    } finally {
        loadingBeds.value = false
    }
}

watch(unitId, loadBeds)
onMounted(loadUnits)
</script>

<template>
    <AdminWrapper title="Disponibilité des lits">
        <template #actions>
            <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-md border hover:bg-muted disabled:opacity-50" title="Actualiser" :disabled="loadingBeds" @click="loadBeds"><RefreshCw class="h-4 w-4" /></button>
        </template>

        <div class="space-y-5">
            <div class="border-b pb-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary"><BedDouble class="h-4 w-4" /></span>
                    <div><h2 class="text-base font-semibold">Lits disponibles par unité</h2><p class="mt-1 text-sm text-muted-foreground">Consultez les lits libres avant une admission ou un transfert.</p></div>
                </div>
            </div>

            <div class="max-w-sm">
                <Select v-model="unitId" :disabled="loadingUnits"><SelectTrigger><SelectValue :placeholder="loadingUnits ? 'Chargement des unités...' : 'Choisir une unité'" /></SelectTrigger><SelectContent><SelectItem v-for="unit in units" :key="unit.id" :value="String(unit.id)">{{ unit.name }}</SelectItem></SelectContent></Select>
            </div>

            <div v-if="error" class="border border-destructive/40 bg-destructive/5 p-4 text-sm text-destructive">{{ error }}</div>
            <div v-else-if="loadingBeds" class="flex items-center gap-2 border p-6 text-sm text-muted-foreground"><Spinner class="h-4 w-4" /> Chargement des lits disponibles...</div>
            <div v-else-if="!unitId" class="border border-dashed p-8 text-center text-sm text-muted-foreground"><Building2 class="mx-auto mb-2 h-5 w-5" /> Sélectionnez une unité pour voir ses lits disponibles.</div>
            <div v-else-if="!beds.length" class="border border-dashed p-8 text-center text-sm text-muted-foreground"><BedDouble class="mx-auto mb-2 h-5 w-5" /> Aucun lit disponible dans {{ selectedUnit?.name ?? 'cette unité' }}.</div>
            <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <section v-for="room in rooms" :key="room.room" class="border p-4">
                    <h3 class="text-sm font-semibold">Chambre {{ room.room }}</h3>
                    <div class="mt-3 flex flex-wrap gap-2"><Badge v-for="bed in room.beds" :key="bed.id" variant="outline" class="gap-1"><BedDouble class="h-3 w-3" /> Lit {{ bed.code }}</Badge></div>
                </section>
            </div>
        </div>
    </AdminWrapper>
</template>
