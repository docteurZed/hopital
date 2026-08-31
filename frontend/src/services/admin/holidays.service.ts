import { api } from '@/services'
import type { PaginationMeta, Holidays, HolidayDto, HolidayListQuery } from '@/types'

const RESOURCE = '/admin/holidays'

interface HolidayListStats {
    total: number
}

interface HolidayListPayload {
    data?: unknown
    meta?: PaginationMeta
    stats?: HolidayListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const HolidaysService = {
    async getAll(params: HolidayListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as HolidayListPayload

        return {
            data: unwrapCollection<Holidays>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getById(id: number): Promise<Holidays> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Holidays>(response?.data)
    },

    async create(payload: HolidayDto): Promise<Holidays> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Holidays>(response?.data)
    },

    async update(id: number, payload: Partial<HolidayDto>): Promise<Holidays> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Holidays>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },
}
