<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { Badge, Button, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { usePatientFlow } from '@/composables'
import { VISIT_V2_STATUS_LABELS } from '@/types'
import { formatDate } from '@/lib/utils'

const router = useRouter()
const { visits, fetchVisits, loadingVisits, visitsMeta, visitQuery, closeVisit, cancelVisit } = usePatientFlow()
const search = ref('')

function submitSearch() {
    fetchVisits({ search: search.value.trim(), page: 1 })
}

function onSearchInput(value: string) {
    search.value = value
    if (value.trim() === '') fetchVisits({ search: '', page: 1 })
}

function openVisit(id: number) {
    router.push({ name: 'admin.visits.view', params: { id } })
}

function changePage(page: number) {
    fetchVisits({ page })
}

async function markClosed(id: number) {
    await closeVisit(id)
}

async function markCancelled(id: number) {
    await cancelVisit(id)
}

onMounted(async () => {
    search.value = visitQuery.value.search ?? ''
    await fetchVisits()
})
</script>

<template>
    <AdminWrapper title="Visites">
        <template #actions>
            <AdminListToolbar
                :search="search"
                placeholder="Référence, patient, téléphone..."
                action-label="Nouvelle admission"
                @update:search="onSearchInput"
                @search="submitSearch"
                @action="router.push({ name: 'admin.admission' })"
            />
        </template>

        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Référence</TableHead>
                        <TableHead>Patient</TableHead>
                        <TableHead>Arrivée</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="visit in visits" :key="visit.id" class="cursor-pointer" @click="openVisit(visit.id)">
                        <TableCell class="font-medium">{{ visit.reference }}</TableCell>
                        <TableCell>{{ visit.patient?.full_name ?? '—' }}</TableCell>
                        <TableCell>{{ visit.arrival_at ? formatDate(visit.arrival_at, true) : '—' }}</TableCell>
                        <TableCell>
                            <Badge variant="outline">{{ VISIT_V2_STATUS_LABELS[visit.status] }}</Badge>
                        </TableCell>
                        <TableCell class="space-x-2" @click.stop>
                            <Button size="sm" variant="outline" @click="openVisit(visit.id)">Détails</Button>
                            <Button size="sm" variant="outline" @click="markClosed(visit.id)">Clôturer</Button>
                            <Button size="sm" variant="outline" @click="markCancelled(visit.id)">Annuler</Button>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!loadingVisits && visits.length === 0">
                        <TableCell colspan="5" class="text-center text-muted-foreground py-8">Aucune visite trouvée.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="visitsMeta" @change="changePage" />
    </AdminWrapper>
</template>
