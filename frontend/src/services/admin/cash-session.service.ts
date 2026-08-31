import { api } from '@/services'
import type { CashSessionRecord, PaginationMeta } from '@/types'

function unwrapCollection<T>(payload: any): T[] {
    return Array.isArray(payload?.data) ? payload.data as T[] : []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const CashSessionService = {
    async getAll(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/cash-sessions', { params, signal })) as any
        return {
            data: unwrapCollection<CashSessionRecord>(response),
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 } as PaginationMeta,
        }
    },

    async getCurrent(): Promise<CashSessionRecord | null> {
        const response = (await api.get<any>('/admin/cash-sessions/current')) as any
        return response?.data ?? null
    },

    async getDetail(sessionId: number): Promise<CashSessionRecord> {
        const response = await api.get<any>(`/admin/cash-sessions/${sessionId}`)
        return unwrapItem<CashSessionRecord>(response)
    },

    async open(payload: { unit_id?: number | null; opening_amount?: number; notes?: string | null }) {
        const response = await api.post<any>('/admin/cash-sessions/open', payload)
        return unwrapItem<CashSessionRecord>(response)
    },

    async close(sessionId: number, payload: { declared_amount: number; closing_notes?: string | null }) {
        const response = await api.post<any>(`/admin/cash-sessions/${sessionId}/close`, payload)
        return unwrapItem<CashSessionRecord>(response)
    },

    async remit(sessionId: number, payload: { remittance_notes?: string | null }) {
        const response = await api.post<any>(`/admin/cash-sessions/${sessionId}/remit`, payload)
        return unwrapItem<CashSessionRecord>(response)
    },
}
