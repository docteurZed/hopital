import { api } from '@/services'
import type { ImagingReportRecord, PaginationMeta } from '@/types'

interface ImagingListPayload {
    data?: unknown
    meta?: PaginationMeta
}

function unwrapCollection<T>(payload: any): T[] {
    return Array.isArray(payload?.data) ? payload.data as T[] : []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const ImagingService = {
    async start(orderItemId: number) {
        const response = (await api.post<any>(`/admin/imaging/reports/${orderItemId}/start`)) as any
        return unwrapItem(response)
    },

    async getReports(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/imaging/reports', { params, signal })) as unknown as ImagingListPayload
        return {
            data: unwrapCollection<ImagingReportRecord>(response),
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async getStats(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/imaging/reports/stats', { params, signal })) as any
        return (response?.data ?? { all: 0, pending: 0, validated: 0 }) as { all: number; pending: number; validated: number }
    },

    async saveReport(orderItemId: number, payload: Record<string, any>) {
        const response = await api.put<any>(`/admin/imaging/reports/${orderItemId}`, payload)
        return unwrapItem(response)
    },

    async validateReport(orderItemId: number) {
        const response = await api.post<any>(`/admin/imaging/reports/${orderItemId}/validate`)
        return unwrapItem(response)
    },
}
