import { api } from '@/services'
import type { PaginationMeta, Units, UnitDto, UnitListQuery } from '@/types'

const RESOURCE = '/admin/units'

interface UnitListStats {
    total: number
    active: number
    inactive: number
}

interface UnitListPayload {
    data?: unknown
    meta?: PaginationMeta
    stats?: UnitListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const UnitsService = {
    async getAll(params: UnitListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as UnitListPayload

        return {
            data: unwrapCollection<Units>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getActiveUnits(): Promise<Units[]> {
        const response = await api.get<any>(`${RESOURCE}/active`)
        return unwrapCollection<Units>(response?.data)
    },

    async getById(id: number): Promise<Units> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Units>(response?.data)
    },

    async create(payload: UnitDto): Promise<Units> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Units>(response?.data)
    },

    async update(id: number, payload: Partial<UnitDto>): Promise<Units> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Units>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },

    async toggleStatus(id: number, isActive: boolean): Promise<Units> {
        const response = await api.put<any>(`${RESOURCE}/${id}/status`, { is_active: isActive })
        return unwrapItem<Units>(response?.data)
    },
}
