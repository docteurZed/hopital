import { api } from '@/services'
import type { PaginationMeta, Constantes, ConstanteDto, ConstanteListQuery } from '@/types'

const RESOURCE = '/admin/constantes'

interface ConstanteListStats {
    total: number
    active: number
    inactive: number
}

interface ConstanteListPayload {
    data?: unknown
    meta?: PaginationMeta
    stats?: ConstanteListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const ConstantesService = {
    async getAll(params: ConstanteListQuery = {}, signal?: AbortSignal) {
        const response = await api.get<any>(RESOURCE, {
            params,
            signal,
        }) as unknown as ConstanteListPayload

        return {
            data: unwrapCollection<Constantes>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getActiveConstantes(): Promise<Constantes[]> {
        const response = await api.get<any>(`${RESOURCE}/active`)
        return unwrapCollection<Constantes>(response?.data)
    },

    async getById(id: number): Promise<Constantes> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Constantes>(response?.data)
    },

    async create(payload: ConstanteDto): Promise<Constantes> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Constantes>(response?.data)
    },

    async update(id: number, payload: Partial<ConstanteDto>): Promise<Constantes> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Constantes>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },

    async toggleStatus(id: number, isActive: boolean): Promise<Constantes> {
        const response = await api.put<any>(`${RESOURCE}/${id}/status`, { is_active: isActive })
        return unwrapItem<Constantes>(response?.data)
    },
}
