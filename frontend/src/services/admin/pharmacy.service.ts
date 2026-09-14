import { api } from '@/services'
import type { DispensationRecord, PaginationMeta, PharmacyStockRecord, PrescriptionRecord } from '@/types'

interface PharmacyListPayload {
    data?: unknown
    meta?: PaginationMeta
}

function unwrapCollection<T>(payload: any): T[] {
    return Array.isArray(payload?.data) ? payload.data as T[] : []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const PharmacyService = {
    async getStockMovements(pharmacyStockId: number) {
        const response = (await api.get<any>('/admin/stock-movements', { params: { pharmacy_stock_id: pharmacyStockId } })) as any
        return (response?.data ?? response ?? []) as Array<{ id: number; movement_type: string; quantity: number; quantity_before: number; quantity_after: number; reason: string | null; occurred_at: string; recorder?: { full_name?: string | null } | null }>
    },

    async getPrescriptions(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/pharmacy/prescriptions', { params, signal })) as unknown as PharmacyListPayload
        return {
            data: unwrapCollection<PrescriptionRecord>(response),
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async createPrescription(payload: Record<string, any>) {
        const response = await api.post<any>('/admin/pharmacy/prescriptions', payload)
        return unwrapItem(response)
    },

    async getDispensations(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/pharmacy/dispensations', { params, signal })) as unknown as PharmacyListPayload
        return {
            data: unwrapCollection<DispensationRecord>(response),
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async createDispensation(payload: Record<string, any>) {
        const response = await api.post<any>('/admin/pharmacy/dispensations', payload)
        return unwrapItem(response)
    },

    async getStocks(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/pharmacy/stocks', { params, signal })) as unknown as PharmacyListPayload
        return {
            data: unwrapCollection<PharmacyStockRecord>(response),
            meta: response?.meta ?? { current_page: 1, last_page: 1, per_page: 10, total: 0 },
        }
    },

    async createStock(payload: Record<string, any>) {
        const response = await api.post<any>('/admin/pharmacy/stocks', payload)
        return unwrapItem<PharmacyStockRecord>(response)
    },

    async updateStock(stockId: number, payload: Record<string, any>) {
        const response = await api.put<any>(`/admin/pharmacy/stocks/${stockId}`, payload)
        return unwrapItem<PharmacyStockRecord>(response)
    },
}
