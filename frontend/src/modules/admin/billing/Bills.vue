<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Badge, Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import { BillingService } from '@/services'
import { BILLING_DOCUMENT_STATUS_LABELS, PermissionEnum, type BillingRecord, type PaginationMeta } from '@/types'
import { useAuthStore } from '@/stores'
import { toast } from 'vue-sonner'
import { ArrowRight, Banknote, CheckCircle2, FileText, Plus, Search, WalletCards } from 'lucide-vue-next'

const router = useRouter()
const auth = useAuthStore()
const search = ref('')
const status = ref<'all' | 'draft' | 'issued' | 'paid' | 'cancelled'>('all')
const billings = ref<BillingRecord[]>([])
const loading = ref(false)
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const stats = ref({ all: 0, draft: 0, issued: 0, paid: 0, cancelled: 0 })

const generateDialogOpen = ref(false)
const visitIdForBilling = ref('')
const generating = ref(false)

const STATUS_VARIANTS: Record<string, 'default' | 'outline' | 'destructive'> = { draft: 'outline', issued: 'outline', partially_paid: 'outline', paid: 'default', cancelled: 'destructive' }

async function fetchStats() {
    try { stats.value = await BillingService.getStats({ search: search.value.trim() || undefined }) }
    catch { /* les compteurs restent inchangés en cas d'échec silencieux */ }
}

async function fetchBills(page = 1, perPage = meta.value.per_page) {
    loading.value = true
    try {
        const response = await BillingService.getBills({
            page,
            per_page: perPage,
            search: search.value.trim() || undefined,
            status: status.value !== 'all' ? status.value : undefined,
        })
        billings.value = response.data
        meta.value = response.meta
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de charger les factures.') }
    finally { loading.value = false }
}

function submitSearch() { fetchBills(1); fetchStats() }
function clearSearch() { search.value = ''; fetchBills(1); fetchStats() }
function filterByStatus(value: typeof status.value) { status.value = value; fetchBills(1) }

function openGenerateDialog() {
    visitIdForBilling.value = ''
    generateDialogOpen.value = true
}

async function generateBilling() {
    if (!visitIdForBilling.value) { toast.error('Indiquez l’admission concernée.'); return }
    generating.value = true
    try {
        await BillingService.generateBill({ visit_id: Number(visitIdForBilling.value), context: 'unique' })
        toast.success('Facture générée.')
        generateDialogOpen.value = false
        await Promise.all([fetchBills(1), fetchStats()])
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de générer cette facture.')
    } finally {
        generating.value = false
    }
}

async function issueBilling(id: number) {
    try {
        await BillingService.issueBill(id)
        toast.success('Facture émise.')
        await Promise.all([fetchBills(meta.value.current_page), fetchStats()])
    } catch (error: any) {
        toast.error(error?.message ?? 'Erreur lors de l’émission.')
    }
}

function openPayment(billing: BillingRecord) {
    router.push({ name: 'admin.billing.payment.create', params: { id: billing.id } })
}

function openVisit(billing: BillingRecord) {
    if (billing.visit_id) router.push({ name: 'admin.visits.view', params: { id: billing.visit_id } })
}

onMounted(() => { fetchBills(); fetchStats() })
</script>

<template>
    <AdminWrapper title="Facturation - Factures">
        <template #actions>
            <AdminListToolbar v-model:search="search" placeholder="Référence, patient..." @search="submitSearch" @clear="clearSearch" />
            <Button v-if="auth.can(PermissionEnum.CREATE_BILLINGS)" class="gap-2" @click="openGenerateDialog"><Plus class="w-4 h-4" /> Générer une facture</Button>
        </template>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-6">
            <button type="button" class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50" :class="status === 'all' ? 'border-primary/60 bg-primary/5' : ''" @click="filterByStatus('all')">
                <Banknote class="w-4 h-4 text-slate-500 mb-2" /><p class="text-2xl font-bold">{{ stats.all }}</p><p class="text-xs text-muted-foreground">Toutes</p>
            </button>
            <button type="button" class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50" :class="status === 'draft' ? 'border-primary/60 bg-primary/5' : ''" @click="filterByStatus('draft')">
                <FileText class="w-4 h-4 text-amber-600 mb-2" /><p class="text-2xl font-bold text-amber-600">{{ stats.draft }}</p><p class="text-xs text-muted-foreground">Brouillons</p>
            </button>
            <button type="button" class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50" :class="status === 'issued' ? 'border-primary/60 bg-primary/5' : ''" @click="filterByStatus('issued')">
                <WalletCards class="w-4 h-4 text-blue-600 mb-2" /><p class="text-2xl font-bold text-blue-600">{{ stats.issued }}</p><p class="text-xs text-muted-foreground">Émises</p>
            </button>
            <button type="button" class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50" :class="status === 'paid' ? 'border-primary/60 bg-primary/5' : ''" @click="filterByStatus('paid')">
                <CheckCircle2 class="w-4 h-4 text-emerald-600 mb-2" /><p class="text-2xl font-bold text-emerald-600">{{ stats.paid }}</p><p class="text-xs text-muted-foreground">Payées</p>
            </button>
            <button type="button" class="rounded-2xl border bg-card p-4 text-left transition-colors hover:border-primary/50" :class="status === 'cancelled' ? 'border-primary/60 bg-primary/5' : ''" @click="filterByStatus('cancelled')">
                <FileText class="w-4 h-4 text-destructive mb-2" /><p class="text-2xl font-bold text-destructive">{{ stats.cancelled }}</p><p class="text-xs text-muted-foreground">Annulées</p>
            </button>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20">
                        <TableHead>Facture</TableHead>
                        <TableHead>Patient</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Total</TableHead>
                        <TableHead>Payé</TableHead>
                        <TableHead>Reste</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="item in 6" :key="item" class="animate-pulse"><TableCell v-for="column in 7" :key="column"><div class="h-4 rounded bg-muted" /></TableCell></TableRow>
                    </template>
                    <template v-else>
                        <TableRow v-for="billing in billings" :key="billing.id" class="hover:bg-muted/10">
                            <TableCell>
                                <p class="font-semibold text-sm">{{ billing.reference }}</p>
                                <p class="text-xs text-muted-foreground">{{ billing.issued_at ? new Date(billing.issued_at).toLocaleDateString() : 'Non émise' }}</p>
                            </TableCell>
                            <TableCell>
                                <button type="button" class="text-sm font-medium text-primary hover:underline" @click="openVisit(billing)">{{ billing.visit?.patient?.full_name ?? `Admission #${billing.visit_id}` }}</button>
                            </TableCell>
                            <TableCell><Badge :variant="STATUS_VARIANTS[billing.status]">{{ BILLING_DOCUMENT_STATUS_LABELS[billing.status] }}</Badge></TableCell>
                            <TableCell class="tabular-nums font-medium">{{ billing.total_amount.toFixed(2) }}</TableCell>
                            <TableCell class="tabular-nums">{{ billing.paid_amount.toFixed(2) }}</TableCell>
                            <TableCell class="tabular-nums font-medium">{{ billing.balance_due.toFixed(2) }}</TableCell>
                            <TableCell>
                                <div class="flex items-center gap-1">
                                    <Button v-if="billing.status === 'draft' && auth.can(PermissionEnum.CREATE_BILLINGS)" size="sm" variant="outline" @click="issueBilling(billing.id)">Émettre</Button>
                                    <Button v-if="billing.status !== 'paid' && billing.balance_due > 0 && auth.can(PermissionEnum.RECORD_PAYMENTS)" size="sm" variant="ghost" class="gap-1" @click="openPayment(billing)"><ArrowRight class="w-3.5 h-3.5" /> Règlement</Button>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!billings.length"><TableCell colspan="7" class="py-8 text-center text-muted-foreground"><Search class="mx-auto mb-2 w-5 h-5 opacity-40" />Aucune facture trouvée.</TableCell></TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page" :per-page="meta.per_page" @page-change="(page) => fetchBills(page)" @per-page-change="(perPage) => fetchBills(1, perPage)" />

        <Dialog v-model:open="generateDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Générer une facture</DialogTitle>
                    <DialogDescription>Regroupe tous les actes non facturés de l’admission en une facture.</DialogDescription>
                </DialogHeader>
                <Field><FieldLabel>ID Admission</FieldLabel><Input v-model="visitIdForBilling" placeholder="Ex: 12" /></Field>
                <DialogFooter>
                    <Button variant="outline" @click="generateDialogOpen = false">Annuler</Button>
                    <Button :disabled="generating" @click="generateBilling">Générer</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>

