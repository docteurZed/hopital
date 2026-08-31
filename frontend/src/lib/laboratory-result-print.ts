import config from '@/config'

interface LaboratoryPrintItem {
    analyte_name: string
    value: string | null
    unit: string | null
    normal_range: string | null
    reference_min?: number | string | null
    reference_max?: number | string | null
    reference_text?: string | null
    is_abnormal: boolean
    comment: string | null
}

function escapeHtml(value: string): string {
    return value.replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[character] ?? character)
}

function formatBound(value: number | string | null | undefined): string {
    if (value === null || value === undefined || value === '') return '—'
    const numeric = Number(value)
    return Number.isNaN(numeric) ? String(value) : numeric.toLocaleString('fr-FR')
}

function referenceLabel(item: LaboratoryPrintItem): string {
    if (item.reference_text) return item.reference_text
    if (item.reference_min !== null && item.reference_min !== undefined || item.reference_max !== null && item.reference_max !== undefined) {
        return `${formatBound(item.reference_min)} à ${formatBound(item.reference_max)}${item.unit ? ` ${item.unit}` : ''}`
    }
    return item.normal_range || '—'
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

export function printLaboratoryResult(options: {
    patientName: string
    visitId: number | string
    examinationName: string
    items: LaboratoryPrintItem[]
    conclusion: string
}): boolean {
    const rows = options.items.map((item) => `<tr class="${item.is_abnormal ? 'abnormal' : ''}"><td>${escapeHtml(item.analyte_name)}</td><td>${escapeHtml(item.value ?? '—')}</td><td>${escapeHtml(item.unit || '—')}</td><td>${escapeHtml(referenceLabel(item))}</td><td>${escapeHtml(item.comment || '—')}</td></tr>`).join('')
    return printHtml(`<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Résultats ${escapeHtml(options.examinationName)}</title><style>body{font-family:Arial,sans-serif;color:#111;margin:32px}.center{text-align:center;border-bottom:2px solid #111;padding-bottom:12px;margin-bottom:18px}.center h1{margin:0 0 6px;font-size:20px}.center p{margin:2px 0;font-size:12px}.doc-head{display:flex;justify-content:space-between;border-bottom:1px solid #ccc;padding-bottom:12px;margin-bottom:20px}h2{margin:0;font-size:18px}p{margin:4px 0;font-size:13px}table{width:100%;border-collapse:collapse;margin-top:16px;font-size:13px}th,td{border:1px solid #ccc;padding:8px;text-align:left}.abnormal td:nth-child(2){color:#b91c1c;font-weight:bold}.conclusion{margin-top:22px;border-top:1px solid #ccc;padding-top:12px;white-space:pre-wrap}</style></head><body><header class="center"><h1>${escapeHtml(config.appName)}</h1><p>${escapeHtml(config.appAddress)}</p><p>Tél: ${escapeHtml(config.appPhone)}</p><p>N° autorisation: ${escapeHtml(config.appAuthorization)}</p></header><section class="doc-head"><div><h2>Résultats de laboratoire</h2><p>Patient: ${escapeHtml(options.patientName)}</p><p>Admission #${escapeHtml(String(options.visitId))}</p></div><div><p>Analyse: ${escapeHtml(options.examinationName)}</p></div></section><table><thead><tr><th>Paramètre</th><th>Résultat</th><th>Unité</th><th>Valeurs de référence</th><th>Commentaire</th></tr></thead><tbody>${rows}</tbody></table><div class="conclusion"><strong>Conclusion</strong><br>${escapeHtml(options.conclusion || '—')}</div></body></html>`)
}
