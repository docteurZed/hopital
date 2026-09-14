<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { Badge, Button, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { useVisits } from '@/composables'
import { VISIT_STATUS_LABELS } from '@/types'
import { formatDate } from '@/lib/utils'
import { Clock3, ClockAlert, ClockPlus, Eye, Search, Trash, X } from 'lucide-vue-next'

const auth = useAuthStore()
const router = useRouter()

const { visits, fetchVisits, loadingVisits, visitsMeta, visitStats, visitQuery, closeVisit, cancelVisit } = useVisits()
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

onMounted(async () => {
    search.value = visitQuery.value.search ?? ''
    await fetchVisits()
})
</script>

<template>
    <AdminWrapper title="Admissions">
        <template #actions>
            <AdminListToolbar :search="search" placeholder="Référence, patient, téléphone..."
                action-label="Nouvelle admission" :permission="PermissionEnum.CREATE_VISITS" @update:search="onSearchInput" @search="submitSearch"
                @action="router.push({ name: 'admin.admission' })" />
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <Clock3 class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ visitStats.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <ClockPlus class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ visitStats.today_visits }}</p>
                <p class="text-xs text-muted-foreground">Admission du jour</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <ClockAlert class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ visitStats.today_waiting_visits }}</p>
                <p class="text-xs text-muted-foreground">Admission en attente aujourd'hui</p>
            </div>
        </div>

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
                    <template v-if="loadingVisits">
                        <TableRow v-for="i in 8" :key="i" class="animate-pulse border-b border-border/50">
                            <TableCell v-for="col in 5" :key="col">
                                <div class="h-4 bg-muted rounded-full"
                                    :style="{ width: Math.random() * 40 + 40 + '%' }" />
                            </TableCell>
                        </TableRow>
                    </template>

                    <template v-else>
                        <TableRow v-for="visit in visits" :key="visit.id" class="cursor-pointer"
                            @click="openVisit(visit.id)">
                            <TableCell class="font-medium">{{ visit.reference }}</TableCell>
                            <TableCell>{{ visit.patient?.full_name ?? '—' }}</TableCell>
                            <TableCell>{{ visit.arrival_at ? formatDate(visit.arrival_at, true) : '—' }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ VISIT_STATUS_LABELS[visit.status] }}</Badge>
                            </TableCell>
                            <TableCell class="space-x-2" @click.stop>
                                <Button v-if="auth.can(PermissionEnum.VIEW_VISITS)" variant="ghost" size="icon"
                                    class="h-8 w-8" @click="openVisit(visit.id)" title="Voir">
                                    <Eye class="w-3.5 h-3.5" />
                                </Button>
                                <Button v-if="auth.can(PermissionEnum.COMPLETE_VISITS) && !['completed', 'cancelled'].includes(visit.status)" variant="ghost" size="icon"
                                    class="h-8 w-8 text-yellow-500" @click="closeVisit(visit.id)" title="Clôturer">
                                    <X class="w-3.5 h-3.5" />
                                </Button>

                                <Button v-if="auth.can(PermissionEnum.UPDATE_VISITS) && !['completed', 'cancelled'].includes(visit.status)" variant="ghost" size="icon"
                                    class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
                                    @click="cancelVisit(visit.id)" title="Supprimer">
                                    <Trash class="w-3.5 h-3.5" />
                                </Button>
                            </TableCell>
                        </TableRow>

                        <TableRow v-if="visits.length === 0">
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

        <AdminServerPagination :total="visitsMeta?.total ?? 0" :current-page="visitsMeta?.current_page ?? 1"
            :last-page="visitsMeta?.last_page ?? 1" :per-page="visitsMeta?.per_page ?? 10"
            @page-change="(page) => fetchVisits({ page })"
            @per-page-change="(perPage) => fetchVisits({ per_page: perPage, page: 1 })" />
    </AdminWrapper>
</template>
