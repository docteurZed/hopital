import { api } from '@/services'
import type { PaginationMeta } from '@/types'

interface CareListPayload {
    data?: unknown
    meta?: PaginationMeta
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const CareService = {
    async start(orderItemId: number) {
        const response = (await api.post<any>(`/admin/care-executions/${orderItemId}/start`)) as any
        return unwrapItem(response)
    },

    async complete(orderItemId: number, payload: { dose?: string | null; details?: string | null; has_incident?: boolean; incident_notes?: string | null }) {
        const response = (await api.post<any>(`/admin/care-executions/${orderItemId}/complete`, payload)) as any
        return unwrapItem(response)
    },

    async cancel(orderItemId: number, reason: string) {
        const response = (await api.post<any>(`/admin/care-executions/${orderItemId}/cancel`, { reason })) as any
        return unwrapItem(response)
    },

    async getAll(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/care-executions', { params, signal })) as unknown as CareListPayload
        return {
            data: Array.isArray(response?.data) ? response.data : [],
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async getStats(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/care-executions/stats', { params, signal })) as any
        return (response?.data ?? { all: 0, planned: 0, started: 0, completed: 0, cancelled: 0 }) as { all: number; planned: number; started: number; completed: number; cancelled: number }
    },

    async save(orderItemId: number, payload: Record<string, any>) {
        const response = await api.put<any>(`/admin/care-executions/${orderItemId}`, payload)
        return unwrapItem(response)
    },
}
