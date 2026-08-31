import { api } from '@/services'
import type { PaginationMeta, Insurances, InsuranceDto, InsuranceListQuery } from '@/types'

const RESOURCE = '/admin/insurances'

interface InsuranceListStats {
    total: number
    active: number
    inactive: number
}

interface InsuranceListPayload {
    data?: unknown
    meta?: PaginationMeta
    stats?: InsuranceListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const InsurancesService = {
    async getAll(params: InsuranceListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as InsuranceListPayload

        return {
            data: unwrapCollection<Insurances>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getActiveInsurances(): Promise<Insurances[]> {
        const response = await api.get<any>(`${RESOURCE}/active`)
        return unwrapCollection<Insurances>(response?.data)
    },

    async getById(id: number): Promise<Insurances> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Insurances>(response?.data)
    },

    async create(payload: InsuranceDto): Promise<Insurances> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Insurances>(response?.data)
    },

    async update(id: number, payload: Partial<InsuranceDto>): Promise<Insurances> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Insurances>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },

    async toggleStatus(id: number, isActive: boolean): Promise<Insurances> {
        const response = await api.put<any>(`${RESOURCE}/${id}/status`, { is_active: isActive })
        return unwrapItem<Insurances>(response?.data)
    },
}
