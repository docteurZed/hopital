<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { AdminWrapper } from '../components'
import { Badge, Button, Field, FieldLabel, Input, Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components'
import { BillingService, CashSessionService } from '@/services'
import { BILLING_DOCUMENT_STATUS_LABELS, type BillingRecord, type CashSessionRecord } from '@/types'
import { ArrowLeft, CheckCircle, Printer, Receipt, Unlock, Wallet } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import { formatDate } from '@/lib/utils'
import config from '@/config'
import { printBillingReceipt } from '@/lib/billing-print'

const route = useRoute()
const router = useRouter()
const billingId = computed(() => Number(route.params.id))
const billing = ref<BillingRecord | null>(null)
const loading = ref(true)
const submitting = ref(false)
const currentCashSession = ref<CashSessionRecord | null>(null)
const openingCashSession = ref(false)
const openingAmount = ref('0')
const amount = ref('')
const paymentMethod = ref('cash')
const paid = ref(false)

const receiptNumber = ref('')
const paymentDate = ref<string>('')
const amountValue = computed(() => Number(amount.value))

// Les items sont déjà choisis lors de l'émission de la facture (VisitView) : ici on règle
// simplement le montant restant patient de la facture.
const payerRemaining = computed(() => {
    if (!billing.value) return 0
    return billing.value.patient_balance_due ?? billing.value.balance_due
})

const canSubmitPayment = computed(() => Boolean(currentCashSession.value) && !submitting.value && amountValue.value > 0 && amountValue.value <= payerRemaining.value)

const paymentMethodLabels: Record<string, string> = {
    cash: 'Espèces',
    card: 'Carte bancaire',
    mobile_money: 'Mobile Money',
    transfer: 'Virement',
    check: 'Chèque',
    other: 'Autre',
}

function itemLabel(item: NonNullable<BillingRecord['items']>[number]) {
    return (
        item.order_item?.prestation_unit?.prestation?.name ||
        item.order_item?.prescription_item?.medication_name ||
        item.order_item?.prescription_item?.medication?.brand?.name ||
        item.order_item?.prescription_item?.medication?.dci?.name ||
        item.label ||
        `Élément #${item.order_item_id}`
    )
}

function itemUnitLabel(item: NonNullable<BillingRecord['items']>[number]) {
    return item.order_item?.prestation_unit?.unit?.name ?? (item.order_item?.prescription_item ? 'Pharmacie' : null)
}

function printReceipt() {
    if (!billing.value) return
    const printed = printBillingReceipt({
        billing: billing.value,
        visitReference: `#${billing.value.visit_id}`,
        patientName: billing.value.visit?.patient?.full_name,
        statusLabel: BILLING_DOCUMENT_STATUS_LABELS[billing.value.status],
        itemLabel,
        receiptReference: receiptNumber.value || billing.value.reference,
        paymentDate: paymentDate.value,
        paymentMethodLabel: paymentMethodLabels[paymentMethod.value] ?? paymentMethod.value,
    })
    if (!printed) toast.error('Impossible d’imprimer le reçu.')
}

async function loadBilling() {
    loading.value = true
    try {
        const [billingResponse, cashSessionResponse] = await Promise.all([
            BillingService.getById(billingId.value),
            CashSessionService.getCurrent(),
        ])
        billing.value = billingResponse
        currentCashSession.value = cashSessionResponse
        const fallbackAmount = billing.value.patient_balance_due ?? billing.value.balance_due
        amount.value = fallbackAmount > 0 ? String(fallbackAmount) : ''
    } catch {
        toast.error('Facture introuvable.')
        router.push({ name: 'admin.billing.bills' })
    } finally {
        loading.value = false
    }
}

async function openCashSession() {
    openingCashSession.value = true
    try {
        currentCashSession.value = await CashSessionService.open({
            opening_amount: Number(openingAmount.value || 0),
            notes: 'Caisse ouverte depuis l’écran de règlement.',
        })
        toast.success('Caisse ouverte. Vous pouvez enregistrer le paiement.')
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible d’ouvrir la caisse.')
    } finally {
        openingCashSession.value = false
    }
}

async function submitPayment() {
    if (!currentCashSession.value) {
        toast.error('Ouvrez votre caisse avant d’enregistrer un paiement.')
        return
    }
    if (!billing.value || amountValue.value <= 0 || amountValue.value > payerRemaining.value) {
        toast.error('Saisissez un montant valide.')
        return
    }
    submitting.value = true
    try {
        const response = await BillingService.registerPayment(billing.value.id, {
            amount: amountValue.value,
            payment_method: paymentMethod.value,
        })
        receiptNumber.value = response.payment.reference
        paymentDate.value = response?.payment?.created_at ?? new Date().toISOString()
        billing.value = response?.billing ?? billing.value
        currentCashSession.value = await CashSessionService.getCurrent()
        paid.value = true
        printReceipt()
    } catch {
        toast.error("Erreur lors de l'enregistrement du paiement.")
    } finally {
        submitting.value = false
    }
}

onMounted(loadBilling)
</script>

<template>
    <AdminWrapper
        title="Règlement"
        :back="{ name: 'admin.visits.view', params: { id: billing?.visit_id } }"
    >
        <div
            v-if="loading"
            class="rounded-2xl border bg-card p-10 text-center text-sm text-muted-foreground"
        >
            Chargement de la facture...
        </div>

        <div v-else-if="billing" class="space-y-5">
            <div class="flex items-center justify-between gap-3 print:hidden">
                <Button variant="ghost" class="gap-2" @click="router.back()">
                    <ArrowLeft class="w-4 h-4" /> Retour
                </Button>
                <Button v-if="paid" class="gap-2" @click="printReceipt">
                    <Printer class="w-4 h-4" /> Imprimer le reçu
                </Button>
            </div>

            <section class="print:hidden rounded-2xl border bg-card overflow-hidden">
                <header
                    class="flex flex-wrap items-start justify-between gap-4 p-6 bg-muted/30 border-b"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0"
                        >
                            <Receipt class="w-5 h-5" />
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-muted-foreground">
                                Facture
                            </p>
                            <h2 class="text-xl font-bold leading-tight">{{ billing.reference }}</h2>
                            <p class="text-sm text-muted-foreground">
                                Admission #{{ billing.visit_id }}
                            </p>
                        </div>
                    </div>
                    <div class="text-right">
                        <Badge variant="outline" class="mb-2">{{
                            BILLING_DOCUMENT_STATUS_LABELS[billing.status]
                        }}</Badge>
                        <p class="text-2xl font-bold tabular-nums">
                            {{ billing.total_amount.toFixed(2) }}
                        </p>
                        <p class="text-xs text-muted-foreground">Montant total</p>
                    </div>
                </header>

                <div class="p-6 space-y-6">
                    <div
                        class="grid grid-cols-3 divide-x rounded-xl border overflow-hidden text-center"
                    >
                        <div class="p-4">
                            <p class="text-xs text-muted-foreground mb-1">Total facturé</p>
                            <p class="font-semibold tabular-nums">
                                {{ billing.total_amount.toFixed(2) }}
                            </p>
                        </div>
                        <div class="p-4">
                            <p class="text-xs text-muted-foreground mb-1">Déjà payé</p>
                            <p class="font-semibold tabular-nums">
                                {{ billing.paid_amount.toFixed(2) }}
                            </p>
                        </div>
                        <div class="p-4">
                            <p class="text-xs text-muted-foreground mb-1">Reste à régler</p>
                            <p class="font-semibold tabular-nums">
                                {{ payerRemaining.toFixed(2) }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-2xl border bg-background overflow-hidden">
                        <div class="border-b bg-muted/20 px-4 py-3">
                            <h3 class="font-semibold">Éléments facturés</h3>
                            <p class="text-xs text-muted-foreground">Détail des prestations incluses dans cette facture.</p>
                        </div>
                        <div v-if="billing.items?.length" class="divide-y">
                            <div v-for="item in billing.items" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                                <div class="min-w-0">
                                    <p class="font-medium truncate">{{ itemLabel(item) }}</p>
                                    <p v-if="itemUnitLabel(item)" class="text-xs text-muted-foreground">{{ itemUnitLabel(item) }}</p>
                                    <p class="text-xs text-muted-foreground">Qté {{ item.quantity }} · {{ item.unit_price.toFixed(2) }} l’unité</p>
                                </div>
                                <p class="font-semibold tabular-nums">{{ item.gross_amount.toFixed(2) }}</p>
                            </div>
                        </div>
                        <p v-else class="px-4 py-4 text-sm text-muted-foreground">Aucun élément détaillé pour cette facture.</p>
                    </div>

                    <div class="max-w-2xl">
                        <div class="rounded-2xl border bg-muted/20 p-4">
                            <div class="mb-3 flex items-center gap-2">
                                <Wallet class="w-4 h-4 text-primary" />
                                <h3 class="font-semibold">Règlement</h3>
                            </div>

                            <div class="space-y-4">
                                <div v-if="currentCashSession" class="flex items-center justify-between rounded-xl border bg-emerald-50 p-3 text-sm text-emerald-700">
                                    <span>Caisse ouverte #{{ currentCashSession.id }}</span>
                                    <span class="font-semibold tabular-nums">Théorique : {{ currentCashSession.expected_amount.toFixed(2) }}</span>
                                </div>
                                <div v-else class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 space-y-3">
                                    <p>Aucun paiement ne peut être enregistré tant que votre caisse n’est pas ouverte.</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-[1fr_auto] gap-2 items-end">
                                        <Field>
                                            <FieldLabel>Fond de départ</FieldLabel>
                                            <Input v-model="openingAmount" type="number" min="0" step="0.01" />
                                        </Field>
                                        <Button class="gap-2" :disabled="openingCashSession" @click="openCashSession">
                                            <Unlock class="w-4 h-4" />
                                            {{ openingCashSession ? 'Ouverture...' : 'Ouvrir ma caisse' }}
                                        </Button>
                                    </div>
                                </div>

                                <div class="rounded-xl border bg-background p-3">
                                    <Field>
                                        <FieldLabel>Méthode</FieldLabel>
                                        <Select v-model="paymentMethod">
                                            <SelectTrigger><SelectValue /></SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="(label, value) in paymentMethodLabels" :key="value" :value="value">{{ label }}</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>
                                </div>

                                <div class="rounded-xl border bg-background p-3">
                                    <Field>
                                        <FieldLabel>Montant</FieldLabel>
                                        <Input v-model="amount" type="number" min="0" step="0.01" />
                                    </Field>
                                </div>

                                <div class="flex items-center justify-between rounded-xl border bg-background p-3 text-sm">
                                    <span>Reste à régler</span>
                                    <span class="font-semibold tabular-nums">{{ payerRemaining.toFixed(2) }}</span>
                                </div>

                                <Button
                                    class="w-full gap-2"
                                    :disabled="!canSubmitPayment"
                                    @click="submitPayment"
                                >
                                    <CheckCircle class="w-4 h-4" />
                                    {{ submitting ? 'Enregistrement...' : 'Enregistrer le paiement' }}
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="print:block hidden mx-auto max-w-[420px] text-[10px] print:text-black">
                <div class="text-center mb-3 border-b pb-2">
                    <div class="font-bold text-base uppercase">{{ config.appName }}</div>
                    <div>{{ config.appAddress }}</div>
                    <div>Tél : {{ config.appPhone }}</div>
                    <div>Autorisation : {{ config.appAuthorization }}</div>
                </div>

                <div class="text-center mb-3">
                    <div class="font-bold text-sm uppercase">REÇU DE PAIEMENT</div>
                    <div>{{ receiptNumber || billing.reference }}</div>
                </div>

                <div class="space-y-1 border-t border-b py-2">
                    <div class="flex justify-between"><span>Admission</span><span>#{{ billing.visit_id }}</span></div>
                    <div class="flex justify-between"><span>Date</span><span>{{ formatDate(paymentDate || new Date().toISOString(), true) }}</span></div>
                    <div class="flex justify-between"><span>Facture</span><span>{{ billing.reference }}</span></div>
                </div>

                <div class="space-y-1 py-2">
                    <div class="flex justify-between"><span>Montant total</span><span>{{ billing.total_amount.toFixed(2) }}</span></div>
                    <div class="flex justify-between"><span>Montant payé</span><span>{{ billing.paid_amount.toFixed(2) }}</span></div>
                    <div class="flex justify-between font-bold border-t pt-1"><span>Reste à payer</span><span>{{ billing.balance_due.toFixed(2) }}</span></div>
                </div>

                <div class="border-t pt-2 text-center">
                    Merci pour votre confiance.
                </div>
            </section>
        </div>
    </AdminWrapper>
</template>
