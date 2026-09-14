import { api } from '@/services'
import type { LaboratoryResultRecord, LaboratorySpecimenRecord, PaginationMeta } from '@/types'

interface LaboratoryListPayload {
    data?: unknown
    meta?: PaginationMeta
}

function unwrapCollection<T>(payload: any): T[] {
    return Array.isArray(payload?.data) ? payload.data as T[] : []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const LaboratoryService = {
    async getPendingResults(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/laboratory/pending-results', { params, signal })) as any
        return {
            data: (response.data ?? []) as any[],
            meta: response.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async getResultTemplate(orderItemId: number) {
        const response = (await api.get<any>(`/admin/laboratory/results/${orderItemId}/template`)) as any
        return (response.data ?? []) as Array<{
            id: number
            label: string
            field_type: 'text' | 'number' | 'boolean' | 'select'
            options: string[]
            unit: string | null
            reference_min: number | null
            reference_max: number | null
            reference_text: string | null
            is_required: boolean
        }>
    },

    async getSpecimens(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/laboratory/specimens', { params, signal })) as unknown as LaboratoryListPayload
        return {
            data: unwrapCollection<LaboratorySpecimenRecord>(response),
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async createSpecimen(payload: Record<string, any>): Promise<LaboratorySpecimenRecord> {
        const response = await api.post<any>('/admin/laboratory/specimens', payload)
        return unwrapItem(response)
    },

    async updateSpecimenStatus(specimenId: number, payload: { status: string; notes?: string | null }) {
        const response = await api.patch<any>(`/admin/laboratory/specimens/${specimenId}/status`, payload)
        return unwrapItem(response)
    },

    async getResults(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/laboratory/results', { params, signal })) as unknown as LaboratoryListPayload
        return {
            data: unwrapCollection<LaboratoryResultRecord>(response),
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async saveResult(orderItemId: number, payload: Record<string, any>) {
        const response = await api.put<any>(`/admin/laboratory/results/${orderItemId}`, payload)
        return unwrapItem(response)
    },

    async validateResult(orderItemId: number) {
        const response = await api.post<any>(`/admin/laboratory/results/${orderItemId}/validate`)
        return unwrapItem(response)
    },
}
