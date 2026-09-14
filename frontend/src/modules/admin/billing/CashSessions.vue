<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { AdminWrapper, AdminServerPagination } from '../components'
import { Badge, Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, Field, FieldLabel, Input, Textarea } from '@/components'
import { CashSessionService } from '@/services'
import type { CashSessionRecord, PaginationMeta } from '@/types'
import { PermissionEnum } from '@/types'
import { useAuthStore } from '@/stores'
import { toast } from 'vue-sonner'
import { Banknote, Eye, HandCoins, Lock, Unlock } from 'lucide-vue-next'

const auth = useAuthStore()
const currentSession = ref<CashSessionRecord | null>(null)
const sessions = ref<CashSessionRecord[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const loading = ref(false)

const openDialogOpen = ref(false)
const openingAmount = ref('0')
const openingNotes = ref('')

const closeDialogOpen = ref(false)
const declaredAmount = ref('')
const closingNotes = ref('')

const remitDialogOpen = ref(false)
const remittingSession = ref<CashSessionRecord | null>(null)
const remittanceNotes = ref('')

const detailDialogOpen = ref(false)
const detailLoading = ref(false)
const detailSession = ref<CashSessionRecord | null>(null)

const STATUS_LABELS: Record<string, string> = { open: 'Ouverte', closed: 'Clôturée — à verser', remitted: 'Versée à la comptabilité' }
const STATUS_VARIANTS: Record<string, 'default' | 'outline' | 'destructive'> = { open: 'default', closed: 'destructive', remitted: 'outline' }
const canReceiveRemittances = computed(() => auth.can(PermissionEnum.RECEIVE_CASH_REMITTANCES))
const expectedAmount = computed(() => Number(currentSession.value?.expected_amount ?? 0))
const declaredAmountNumber = computed(() => declaredAmount.value === '' ? null : Number(declaredAmount.value))
const closingVariance = computed(() => declaredAmountNumber.value === null ? 0 : Number((declaredAmountNumber.value - expectedAmount.value).toFixed(2)))
const requiresClosingJustification = computed(() => declaredAmountNumber.value !== null && closingVariance.value !== 0)
const detailPaymentsTotal = computed(() => (detailSession.value?.payments ?? []).reduce((total, payment) => total + Number(payment.amount || 0), 0))
const openSessionsCount = computed(() => sessions.value.filter((session) => session.status === 'open').length)
const expectedSessionsAmount = computed(() => sessions.value.reduce((total, session) => total + Number(session.expected_amount || 0), 0))

async function loadCurrent() {
    try { currentSession.value = await CashSessionService.getCurrent() }
    catch { /* pas de caisse ouverte */ }
}

async function fetchSessions(page = 1) {
    loading.value = true
    try {
        const response = await CashSessionService.getAll({ page, per_page: meta.value.per_page })
        sessions.value = response.data
        meta.value = response.meta
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de charger les caisses.') }
    finally { loading.value = false }
}

function openOpenDialog() {
    openingAmount.value = '0'
    openingNotes.value = ''
    openDialogOpen.value = true
}

async function confirmOpen() {
    try {
        currentSession.value = await CashSessionService.open({ opening_amount: Number(openingAmount.value || 0), notes: openingNotes.value || null })
        openDialogOpen.value = false
        toast.success('Caisse ouverte.')
        await fetchSessions(1)
    } catch (error: any) { toast.error(error?.message ?? 'Impossible d’ouvrir la caisse.') }
}

function openCloseDialog() {
    declaredAmount.value = ''
    closingNotes.value = ''
    closeDialogOpen.value = true
}

async function confirmClose() {
    if (!currentSession.value || declaredAmount.value === '') { toast.error('Indiquez le montant compté.'); return }
    if (requiresClosingJustification.value && !closingNotes.value.trim()) { toast.error('Justifiez l’écart avant de clôturer la caisse.'); return }
    try {
        await CashSessionService.close(currentSession.value.id, { declared_amount: Number(declaredAmount.value), closing_notes: closingNotes.value || null })
        currentSession.value = null
        closeDialogOpen.value = false
        toast.success('Caisse clôturée. Reste à la verser à la comptabilité.')
        await fetchSessions(1)
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de clôturer la caisse.') }
}

function openRemitDialog(session: CashSessionRecord) {
    remittingSession.value = session
    remittanceNotes.value = ''
    remitDialogOpen.value = true
}

async function confirmRemit() {
    if (!remittingSession.value) return
    try {
        await CashSessionService.remit(remittingSession.value.id, { remittance_notes: remittanceNotes.value || null })
        remitDialogOpen.value = false
        toast.success('Versement confirmé.')
        await fetchSessions(meta.value.current_page)
    } catch (error: any) { toast.error(error?.message ?? 'Impossible de confirmer ce versement.') }
}

async function openDetailDialog(session: CashSessionRecord) {
    detailDialogOpen.value = true
    detailLoading.value = true
    detailSession.value = session
    try {
        detailSession.value = await CashSessionService.getDetail(session.id)
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de charger le détail de cette caisse.')
    } finally {
        detailLoading.value = false
    }
}

function paymentMethodLabel(method: string | null) {
    const labels: Record<string, string> = { cash: 'Espèces', card: 'Carte', mobile_money: 'Mobile money', bank_transfer: 'Virement', insurance: 'Assurance' }
    return method ? labels[method] ?? method : '-'
}

onMounted(() => { loadCurrent(); fetchSessions() })
</script>

<template>
    <AdminWrapper title="Caisse">
        <div class="relative overflow-hidden rounded-2xl border bg-card mb-6">
            <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40" />
            <div class="px-6 pb-6 -mt-8">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div class="flex items-end gap-3 min-w-0">
                        <div class="w-14 h-14 rounded-full bg-background shadow-sm border flex items-center justify-center shrink-0"><Banknote class="w-6 h-6 text-primary" /></div>
                        <div class="min-w-0"><h2 class="text-lg font-bold">Gestion de caisse</h2><p class="text-sm text-muted-foreground">Ouverture, encaissement et suivi des versements.</p><template v-if="currentSession"><p class="mt-2 text-sm font-semibold">Ouverte depuis {{ new Date(currentSession.opened_at).toLocaleString() }}</p><p class="text-xs text-muted-foreground">Fond de départ : {{ currentSession.opening_amount }} · Montant théorique : {{ currentSession.expected_amount }}</p></template></div>
                    </div>
                    <div class="flex items-center gap-3">
                        <Badge :variant="currentSession ? 'default' : 'outline'">{{ currentSession ? 'Caisse ouverte' : 'Aucune caisse ouverte' }}</Badge>
                        <Button v-if="!currentSession" class="gap-2" @click="openOpenDialog"><Unlock class="w-4 h-4" /> Ouvrir ma caisse</Button>
                        <template v-else><Button variant="outline" class="gap-2" @click="openDetailDialog(currentSession)"><Eye class="w-4 h-4" /> Détail</Button><Button variant="destructive" class="gap-2" @click="openCloseDialog"><Lock class="w-4 h-4" /> Clôturer ma caisse</Button></template>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1"><Banknote class="w-4 h-4 text-slate-500" /></div><p class="text-2xl font-bold leading-none">{{ meta.total }}</p><p class="text-xs text-muted-foreground">Caisses enregistrées</p></div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1"><Unlock class="w-4 h-4 text-emerald-600" /></div><p class="text-2xl font-bold leading-none text-emerald-600">{{ openSessionsCount }}</p><p class="text-xs text-muted-foreground">Caisses ouvertes</p></div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950 flex items-center justify-center mb-1"><HandCoins class="w-4 h-4 text-amber-600" /></div><p class="text-2xl font-bold leading-none text-amber-600">{{ expectedSessionsAmount.toFixed(2) }}</p><p class="text-xs text-muted-foreground">Montant théorique affiché</p></div>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <table class="w-full text-sm">
                <thead class="bg-muted/20">
                    <tr class="text-left">
                        <th class="p-3">Caissier</th>
                        <th class="p-3">Ouverte le</th>
                        <th class="p-3">Attendu</th>
                        <th class="p-3">Compté</th>
                        <th class="p-3">Écart</th>
                        <th class="p-3">Statut</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="loading"><td colspan="7" class="p-8 text-center text-muted-foreground">Chargement...</td></tr>
                    <template v-else>
                        <tr v-for="session in sessions" :key="session.id" class="border-t">
                            <td class="p-3">{{ session.user?.full_name ?? '—' }}</td>
                            <td class="p-3 text-xs text-muted-foreground">{{ new Date(session.opened_at).toLocaleString() }}</td>
                            <td class="p-3">{{ session.expected_amount }}</td>
                            <td class="p-3">{{ session.declared_amount ?? '—' }}</td>
                            <td class="p-3" :class="(session.variance_amount ?? 0) < 0 ? 'text-destructive' : (session.variance_amount ?? 0) > 0 ? 'text-amber-600' : ''">{{ session.variance_amount ?? '—' }}</td>
                            <td class="p-3"><Badge :variant="STATUS_VARIANTS[session.status]">{{ STATUS_LABELS[session.status] }}</Badge></td>
                            <td class="p-3">
                                <div class="flex flex-wrap gap-2">
                                    <Button size="sm" variant="outline" class="gap-2" @click="openDetailDialog(session)"><Eye class="w-4 h-4" /> Détail</Button>
                                    <Button v-if="session.status === 'closed' && canReceiveRemittances" size="sm" variant="outline" class="gap-2" @click="openRemitDialog(session)"><HandCoins class="w-4 h-4" /> Confirmer réception</Button>
                                    <span v-if="session.status === 'remitted'" class="text-xs text-muted-foreground self-center">Reçu par {{ session.remitted_to_user?.full_name ?? '—' }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!sessions.length"><td colspan="7" class="p-8 text-center text-muted-foreground">Aucune caisse enregistrée.</td></tr>
                    </template>
                </tbody>
            </table>
        </div>

        <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page" :per-page="meta.per_page" @page-change="(page) => fetchSessions(page)" @per-page-change="(perPage) => { meta.per_page = perPage; fetchSessions(1) }" />

        <Dialog v-model:open="openDialogOpen">
            <DialogContent>
                <DialogHeader><DialogTitle>Ouvrir ma caisse</DialogTitle><DialogDescription>Indiquez le fond de caisse de départ (généralement 0).</DialogDescription></DialogHeader>
                <Field><FieldLabel>Fond de départ</FieldLabel><Input v-model="openingAmount" type="number" min="0" /></Field>
                <Field><FieldLabel>Notes</FieldLabel><Textarea v-model="openingNotes" rows="2" /></Field>
                <DialogFooter><Button variant="outline" @click="openDialogOpen = false">Annuler</Button><Button @click="confirmOpen">Ouvrir</Button></DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="closeDialogOpen">
            <DialogContent>
                <DialogHeader><DialogTitle>Clôturer ma caisse</DialogTitle><DialogDescription>Comptez l’argent présent dans la caisse et indiquez le montant réel.</DialogDescription></DialogHeader>
                <div class="rounded-lg bg-muted/40 p-3 text-sm">
                    <p class="text-muted-foreground">Montant théorique calculé par la plateforme</p>
                    <p class="text-2xl font-semibold">{{ expectedAmount.toFixed(2) }}</p>
                </div>
                <Field><FieldLabel>Montant compté</FieldLabel><Input v-model="declaredAmount" type="number" min="0" /></Field>
                <p v-if="declaredAmountNumber !== null" class="text-sm" :class="closingVariance === 0 ? 'text-emerald-600' : 'text-amber-600'">Écart : {{ closingVariance.toFixed(2) }}</p>
                <Field><FieldLabel>{{ requiresClosingJustification ? 'Justification obligatoire' : 'Notes' }}</FieldLabel><Textarea v-model="closingNotes" rows="2" placeholder="Justification d’un éventuel écart..." /></Field>
                <DialogFooter><Button variant="outline" @click="closeDialogOpen = false">Annuler</Button><Button variant="destructive" @click="confirmClose">Clôturer</Button></DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="detailDialogOpen">
            <DialogContent class="sm:max-w-4xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Détail de caisse</DialogTitle>
                    <DialogDescription>Recettes enregistrées par la plateforme pour cette session.</DialogDescription>
                </DialogHeader>
                <div v-if="detailSession" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                    <div class="rounded-lg bg-muted/40 p-3"><p class="text-muted-foreground">Fond de départ</p><p class="font-semibold">{{ detailSession.opening_amount }}</p></div>
                    <div class="rounded-lg bg-muted/40 p-3"><p class="text-muted-foreground">Recettes listées</p><p class="font-semibold">{{ detailPaymentsTotal.toFixed(2) }}</p></div>
                    <div class="rounded-lg bg-muted/40 p-3"><p class="text-muted-foreground">Théorique</p><p class="font-semibold">{{ detailSession.expected_amount }}</p></div>
                    <div class="rounded-lg bg-muted/40 p-3"><p class="text-muted-foreground">Écart</p><p class="font-semibold">{{ detailSession.variance_amount ?? '—' }}</p></div>
                </div>
                <div class="rounded-xl border overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/20"><tr class="text-left"><th class="p-3">Référence</th><th class="p-3">Patient</th><th class="p-3">Facture</th><th class="p-3">Mode</th><th class="p-3">Montant</th><th class="p-3">Date</th></tr></thead>
                        <tbody>
                            <tr v-if="detailLoading"><td colspan="6" class="p-8 text-center text-muted-foreground">Chargement...</td></tr>
                            <template v-else>
                                <tr v-for="payment in detailSession?.payments ?? []" :key="payment.id" class="border-t">
                                    <td class="p-3 font-medium">{{ payment.reference }}</td>
                                    <td class="p-3">{{ payment.patient_name ?? '-' }}</td>
                                    <td class="p-3">{{ payment.billing_reference ?? '-' }}</td>
                                    <td class="p-3">{{ paymentMethodLabel(payment.payment_method) }}</td>
                                    <td class="p-3 font-semibold">{{ payment.amount }}</td>
                                    <td class="p-3 text-xs text-muted-foreground">{{ payment.paid_at ? new Date(payment.paid_at).toLocaleString() : '-' }}</td>
                                </tr>
                                <tr v-if="!(detailSession?.payments?.length)"><td colspan="6" class="p-8 text-center text-muted-foreground">Aucun paiement sur cette caisse.</td></tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <DialogFooter><Button variant="outline" @click="detailDialogOpen = false">Fermer</Button></DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="remitDialogOpen">
            <DialogContent>
                <DialogHeader><DialogTitle>Confirmer la réception du versement</DialogTitle><DialogDescription>Cette action atteste que la comptabilité a bien reçu l’argent de cette caisse.</DialogDescription></DialogHeader>
                <Field><FieldLabel>Notes</FieldLabel><Textarea v-model="remittanceNotes" rows="2" /></Field>
                <DialogFooter><Button variant="outline" @click="remitDialogOpen = false">Annuler</Button><Button @click="confirmRemit">Confirmer</Button></DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
