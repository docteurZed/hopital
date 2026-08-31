import config from '@/config'
import { formatDate } from './utils'

function escapeHtml(value: string): string {
    return value.replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[character] ?? character)
}

function printHtml(html: string): boolean {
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

export function printImagingReport(options: {
    patientName: string
    visitId: number | string
    examinationName: string
    report: string | null
    validatedAt?: string | null
    validatorName?: string | null
}): boolean {
    return printHtml(`<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Compte-rendu ${escapeHtml(options.examinationName)}</title><style>body{font-family:Arial,sans-serif;color:#111;margin:32px}.center{text-align:center;border-bottom:2px solid #111;padding-bottom:12px;margin-bottom:18px}.center h1{margin:0 0 6px;font-size:20px}.center p{margin:2px 0;font-size:12px}.doc-head{display:flex;justify-content:space-between;border-bottom:1px solid #ccc;padding-bottom:12px;margin-bottom:20px}h2{margin:0;font-size:18px}p{margin:4px 0;font-size:13px}.report{margin-top:18px;border:1px solid #ccc;padding:14px;white-space:pre-wrap;font-size:13px;line-height:1.6}.meta{margin-top:18px;font-size:12px;color:#444}</style></head><body><header class="center"><h1>${escapeHtml(config.appName)}</h1><p>${escapeHtml(config.appAddress)}</p><p>Tél: ${escapeHtml(config.appPhone)}</p><p>N° autorisation: ${escapeHtml(config.appAuthorization)}</p></header><section class="doc-head"><div><h2>Compte-rendu d’imagerie</h2><p>Patient: ${escapeHtml(options.patientName)}</p><p>Admission #${escapeHtml(String(options.visitId))}</p></div><div><p>Examen: ${escapeHtml(options.examinationName)}</p><p>Validation: ${options.validatedAt ? escapeHtml(formatDate(options.validatedAt, true)) : 'Non validé'}</p></div></section><div class="report">${escapeHtml(options.report || 'Aucun compte-rendu renseigné.')}</div><p class="meta">Validé par : ${escapeHtml(options.validatorName || '—')}</p></body></html>`)
}
