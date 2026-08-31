import { api } from '@/services'
import type { PaginationMeta, Order, OrderDto, OrderListQuery } from '@/types'

const RESOURCE = '/admin/orders'

interface OrderListPayload {
    data?: unknown
    meta?: PaginationMeta
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}
    
function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const OrdersService = {
    async getAll(params: OrderListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as OrderListPayload

        return {
            data: unwrapCollection<Order>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
        }
    },

    async getById(id: number): Promise<Order> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Order>(response?.data)
    },

    async create(payload: OrderDto): Promise<Order> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Order>(response?.data)
    },

    async update(id: number, payload: Partial<OrderDto>): Promise<Order> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Order>(response?.data)
    },
}
    