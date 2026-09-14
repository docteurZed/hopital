<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { AdminServerPagination, AdminWrapper } from '../components'
import { CashSessionService } from '@/services'
import { Badge } from '@/components'
import { HandCoins, Landmark, RefreshCw } from 'lucide-vue-next'
import type { CashSessionRecord } from '@/types'
import { toast } from 'vue-sonner'

const remittedSessions = ref<CashSessionRecord[]>([])
const loading = ref(false)
const meta = ref({ current_page: 1, last_page: 1, per_page: 25, total: 0 })
const remittedTotal = computed(() => remittedSessions.value.reduce((total, session) => total + Number(session.declared_amount ?? session.expected_amount ?? 0), 0))
function money(amount: number) { return `${Number(amount).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} FCFA` }

async function load(page = 1) {
    loading.value = true
    try {
        const cashResponse = await CashSessionService.getAll({ status: 'remitted', page, per_page: meta.value.per_page })
        remittedSessions.value = cashResponse.data
        meta.value = cashResponse.meta
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de charger la comptabilité centrale.') }
    finally { loading.value = false }
}

onMounted(load)
</script>

<template>
    <AdminWrapper title="Comptabilité centrale">
        <template #actions><button type="button" class="inline-flex h-9 items-center gap-2 rounded-lg border px-3 text-sm" title="Actualiser" @click="load(meta.current_page)"><RefreshCw class="h-4 w-4" /> Actualiser</button></template>
        <div class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1"><Landmark class="w-4 h-4 text-slate-500" /></div><p class="text-2xl font-bold leading-none">{{ meta.total }}</p><p class="text-xs text-muted-foreground">Caisses versées</p></div>
                <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1"><HandCoins class="w-4 h-4 text-emerald-600" /></div><p class="text-2xl font-bold leading-none text-emerald-600">{{ remittedSessions.length }}</p><p class="text-xs text-muted-foreground">Versements affichés</p></div>
                <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950 flex items-center justify-center mb-1"><RefreshCw class="w-4 h-4 text-amber-600" /></div><p class="text-2xl font-bold leading-none text-amber-600">{{ money(remittedTotal) }}</p><p class="text-xs text-muted-foreground">Fonds versés</p></div>
            </div>
            <section class="rounded-2xl border bg-card overflow-hidden"><div class="flex items-center gap-2 border-b px-5 py-4"><HandCoins class="h-4 w-4 text-primary" /><h2 class="font-semibold">Fonds versés par les caisses</h2></div><div v-if="loading" class="p-8 text-center text-sm text-muted-foreground">Chargement des versements...</div><div v-else-if="!remittedSessions.length" class="p-8 text-center text-sm text-muted-foreground"><Landmark class="mx-auto mb-2 h-6 w-6 opacity-40" />Aucun fonds versé.</div><div v-else class="overflow-x-auto"><table class="w-full min-w-[760px] text-sm"><thead class="bg-muted/20 text-left text-xs text-muted-foreground"><tr><th class="p-3">Caisse</th><th class="p-3">Caissier</th><th class="p-3">Montant versé</th><th class="p-3">Écart</th><th class="p-3">Date du versement</th><th class="p-3">Réceptionné par</th></tr></thead><tbody><tr v-for="session in remittedSessions" :key="session.id" class="border-t"><td class="p-3 font-medium">#{{ session.id }}</td><td class="p-3">{{ session.user?.full_name ?? '—' }}</td><td class="p-3 font-semibold">{{ money(Number(session.declared_amount ?? session.expected_amount ?? 0)) }}</td><td class="p-3" :class="(session.variance_amount ?? 0) < 0 ? 'text-destructive' : (session.variance_amount ?? 0) > 0 ? 'text-amber-600' : ''">{{ session.variance_amount ?? '0.00' }}</td><td class="p-3 text-xs text-muted-foreground">{{ session.remitted_at ? new Date(session.remitted_at).toLocaleString('fr-FR') : '—' }}</td><td class="p-3">{{ session.remitted_to_user?.full_name ?? '—' }}</td></tr></tbody></table></div></section>
            <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page" :per-page="meta.per_page" @page-change="load" @per-page-change="(perPage) => { meta.per_page = perPage; load(1) }" />
        </div>
    </AdminWrapper>
</template>