import { api } from '@/services'
import type { ConsumableDto, ConsumableIssuanceRecord, ConsumableRecord, ConsumableStockRecord, PaginationMeta } from '@/types'

interface ConsumableListStats {
    total: number
    active: number
    inactive: number
}

function unwrapCollection<T>(payload: any): T[] {
    return Array.isArray(payload?.data) ? payload.data as T[] : []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

function defaultMeta(): PaginationMeta {
    return { current_page: 1, last_page: 1, per_page: 10, total: 0 }
}

export const ConsumablesService = {
    async getAll(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/consumables', { params, signal })) as any
        return {
            data: unwrapCollection<ConsumableRecord>(response),
            meta: response?.meta ?? defaultMeta(),
            extra: { stats: (response?.stats ?? null) as ConsumableListStats | null },
        }
    },

    async getById(id: number) {
        const response = await api.get<any>(`/admin/consumables/${id}`)
        return unwrapItem<ConsumableRecord>(response)
    },

    async create(payload: ConsumableDto) {
        const response = await api.post<any>('/admin/consumables', payload)
        return unwrapItem<ConsumableRecord>(response)
    },

    async update(id: number, payload: ConsumableDto) {
        const response = await api.put<any>(`/admin/consumables/${id}`, payload)
        return unwrapItem<ConsumableRecord>(response)
    },

    async delete(id: number) {
        await api.delete(`/admin/consumables/${id}`)
    },

    async toggleStatus(id: number) {
        const response = await api.put<any>(`/admin/consumables/${id}/status`, {})
        return unwrapItem<ConsumableRecord>(response)
    },

    async getStocks(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/consumables/stocks', { params, signal })) as any
        return { data: unwrapCollection<ConsumableStockRecord>(response), meta: response?.meta ?? defaultMeta() }
    },

    async createStock(payload: Record<string, any>) {
        const response = await api.post<any>('/admin/consumables/stocks', payload)
        return unwrapItem<ConsumableStockRecord>(response)
    },

    async updateStock(stockId: number, payload: Record<string, any>) {
        const response = await api.put<any>(`/admin/consumables/stocks/${stockId}`, payload)
        return unwrapItem<ConsumableStockRecord>(response)
    },

    async getIssuances(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>('/admin/consumables/issuances', { params, signal })) as any
        return { data: unwrapCollection<ConsumableIssuanceRecord>(response), meta: response?.meta ?? defaultMeta() }
    },

    async issue(payload: { visit_id: number; notes?: string | null; items: Array<{ consumable_stock_id: number; quantity: number }> }) {
        const response = await api.post<any>('/admin/consumables/issuances', payload)
        return unwrapItem<ConsumableIssuanceRecord>(response)
    },
}
