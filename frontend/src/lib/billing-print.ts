import type { BillingRecord } from '@/types'
import { formatDate } from './utils'
import config from '@/config'

interface PrintBillingInvoiceOptions {
    billing: BillingRecord
    visitReference?: string | null
    patientName?: string | null
    statusLabel: string
    itemLabel: (item: NonNullable<BillingRecord['items']>[number]) => string
}

interface PrintBillingReceiptOptions extends PrintBillingInvoiceOptions {
    receiptReference: string
    paymentDate?: string | null
    paymentMethodLabel?: string | null
}

function escapeHtml(value: string): string {
    return value.replace(/[&<>'"]/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        "'": '&#39;',
        '"': '&quot;',
    })[character] ?? character)
}

function printHtml(title: string, html: string): boolean {
    const iframe = document.createElement('iframe')
    iframe.style.position = 'fixed'
    iframe.style.right = '0'
    iframe.style.bottom = '0'
    iframe.style.width = '0'
    iframe.style.height = '0'
    iframe.style.border = '0'
    document.body.appendChild(iframe)

    const printWindow = iframe.contentWindow
    const printDocument = iframe.contentDocument ?? printWindow?.document
    if (!printWindow || !printDocument) {
        iframe.remove()
        return false
    }

    printDocument.open()
    printDocument.write(html)
    printDocument.close()
    window.setTimeout(() => {
        printWindow.focus()
        printWindow.print()
        window.setTimeout(() => iframe.remove(), 1000)
    }, 50)

    return true
}

function documentHeader() {
    return `<header class="center"><h1>${escapeHtml(config.appName)}</h1><p>${escapeHtml(config.appAddress)}</p><p>Tél: ${escapeHtml(config.appPhone)}</p><p>N° autorisation: ${escapeHtml(config.appAuthorization)}</p></header>`
}

function billingRows(billing: BillingRecord, itemLabel: PrintBillingInvoiceOptions['itemLabel']) {
    return (billing.items ?? [])
        .map((item) => `
            <tr>
                <td>${escapeHtml(itemLabel(item))}</td>
                <td>${item.quantity.toFixed(2)}</td>
                <td>${item.unit_price.toFixed(2)}</td>
                <td>${(item.patient_amount + item.insurance_amount).toFixed(2)}</td>
            </tr>`)
        .join('')
}

function baseStyles() {
    return 'body{font-family:Arial,sans-serif;color:#111;margin:32px}.center{text-align:center;border-bottom:2px solid #111;padding-bottom:12px;margin-bottom:18px}.center h1{margin:0 0 6px;font-size:20px}.center p{margin:2px 0;font-size:12px}.doc-head{display:flex;justify-content:space-between;border-bottom:1px solid #ccc;padding-bottom:12px;margin-bottom:20px}h2{margin:0;font-size:18px}p{margin:4px 0}table{width:100%;border-collapse:collapse;margin-top:24px}th,td{border-bottom:1px solid #ccc;padding:9px;text-align:left}th:last-child,td:last-child{text-align:right}.total{margin-top:20px;margin-left:auto;width:280px}.total p{display:flex;justify-content:space-between;font-weight:bold}'
}

export function printBillingInvoice({
    billing,
    visitReference,
    patientName,
    statusLabel,
    itemLabel,
}: PrintBillingInvoiceOptions): boolean {
    const rows = billingRows(billing, itemLabel)

    return printHtml(`Facture ${billing.reference}`, `<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><title>Facture ${escapeHtml(billing.reference)}</title>
<style>${baseStyles()}</style>
</head><body>${documentHeader()}<section class="doc-head"><div><h2>Facture ${escapeHtml(billing.reference)}</h2><p>Admission: ${escapeHtml(visitReference ?? `#${billing.visit_id}`)}</p><p>Patient: ${escapeHtml(patientName ?? '—')}</p></div><div><p>Statut: ${escapeHtml(statusLabel)}</p><p>Date: ${billing.issued_at ? formatDate(billing.issued_at, true) : '—'}</p></div></section>
<table><thead><tr><th>Prestation</th><th>Quantité</th><th>Prix unitaire</th><th>Montant</th></tr></thead><tbody>${rows}</tbody></table>
<div class="total"><p><span>Montant total</span><span>${billing.total_amount.toFixed(2)}</span></p><p><span>Montant payé</span><span>${billing.paid_amount.toFixed(2)}</span></p><p><span>Reste à payer</span><span>${billing.balance_due.toFixed(2)}</span></p></div>
</body></html>`)
}

export function printBillingReceipt({
    billing,
    visitReference,
    patientName,
    statusLabel,
    itemLabel,
    receiptReference,
    paymentDate,
    paymentMethodLabel,
}: PrintBillingReceiptOptions): boolean {
    const rows = billingRows(billing, itemLabel)

    return printHtml(`Reçu ${receiptReference}`, `<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><title>Reçu ${escapeHtml(receiptReference)}</title>
<style>${baseStyles()}.payment-note{margin-top:16px;border:1px solid #ccc;padding:10px;font-size:13px}</style>
</head><body>${documentHeader()}<section class="doc-head"><div><h2>Reçu de paiement ${escapeHtml(receiptReference)}</h2><p>Facture: ${escapeHtml(billing.reference)}</p><p>Admission: ${escapeHtml(visitReference ?? `#${billing.visit_id}`)}</p><p>Patient: ${escapeHtml(patientName ?? '—')}</p></div><div><p>Statut: ${escapeHtml(statusLabel)}</p><p>Date: ${paymentDate ? formatDate(paymentDate, true) : formatDate(new Date().toISOString(), true)}</p></div></section>
<table><thead><tr><th>Prestation</th><th>Quantité</th><th>Prix unitaire</th><th>Montant</th></tr></thead><tbody>${rows}</tbody></table>
<div class="total"><p><span>Montant total</span><span>${billing.total_amount.toFixed(2)}</span></p><p><span>Montant payé</span><span>${billing.paid_amount.toFixed(2)}</span></p><p><span>Reste à payer</span><span>${billing.balance_due.toFixed(2)}</span></p></div>
<div class="payment-note">Moyen de paiement : ${escapeHtml(paymentMethodLabel ?? '—')}</div>
</body></html>`)
}
