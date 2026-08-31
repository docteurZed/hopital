import { api } from '@/services'
import type { BillingRecord, PaginationMeta, PaymentRecord, PaymentResult } from '@/types'

interface BillingListPayload<T> {
    data?: unknown
    meta?: PaginationMeta
}

function unwrapCollection<T>(payload: any): T[] {
    return Array.isArray(payload?.data) ? payload.data as T[] : []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const BillingService = {
    async getBills(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/billings', { params, signal })) as unknown as BillingListPayload<BillingRecord>
        return {
            data: unwrapCollection<BillingRecord>(response),
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async getStats(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/billings/stats', { params, signal })) as any
        return (response?.data ?? { all: 0, draft: 0, issued: 0, paid: 0, cancelled: 0 }) as { all: number; draft: number; issued: number; paid: number; cancelled: number }
    },

    async generateBill(payload: { visit_id: number; insurance_id?: number | null; context?: string; notes?: string | null; order_item_ids?: number[] }): Promise<BillingRecord> {
        const response = await api.post<any>('/admin/billings', payload)
        return unwrapItem(response)
    },

    async getById(id: number): Promise<BillingRecord> {
        const response = await api.get<any>(`/admin/billings/${id}`)
        return unwrapItem<BillingRecord>(response?.data)
    },

    async issueBill(id: number): Promise<BillingRecord> {
        const response = await api.post<any>(`/admin/billings/${id}/issue`)
        return unwrapItem(response)
    },

    async cancelBill(id: number, payload: { reason: string }): Promise<BillingRecord> {
        const response = await api.post<any>(`/admin/billings/${id}/cancel`, payload)
        return unwrapItem(response)
    },

    async getPayments(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/payments', { params, signal })) as unknown as BillingListPayload<PaymentRecord>
        return {
            data: unwrapCollection<PaymentRecord>(response),
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async registerPayment(id: number, payload: Record<string, any>): Promise<PaymentResult> {
        const response = await api.post<any>(`/admin/billings/${id}/payments`, payload)
        return unwrapItem(response)
    },
}
