import { api } from '@/services'

export interface AccountingEntry {
    id: number
    reference: string
    journal: string
    label: string
    occurred_at: string
    posted_by: string | null
    lines: Array<{ account_code: string; account_name: string; debit: number; credit: number }>
}

export interface AccountingBalance {
    code: string
    name: string
    type: string
    debit: number
    credit: number
    balance: number
}

export const AccountingService = {
    async entries(params: Record<string, unknown> = {}) {
        const response = (await api.get<any>('/admin/accounting/entries', { params })) as any
        return { data: response?.data ?? [], meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 25, total: 0 } }
    },

    async balances() {
        const response = await api.get<any>('/admin/accounting/balances')
        return (response?.data ?? []) as AccountingBalance[]
    },
}