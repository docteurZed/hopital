import { api } from '@/services'
import type { PaginationMeta, Prestations, PrestationDto, PrestationListQuery } from '@/types'

const RESOURCE = '/admin/prestations'

interface PrestationListStats {
    total: number
    active: number
    inactive: number
}

interface PrestationListPayload {
    data?: unknown
    meta?: PaginationMeta
    stats?: PrestationListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const PrestationsService = {
    async getAll(params: PrestationListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as PrestationListPayload

        return {
            data: unwrapCollection<Prestations>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getActivePrestations(): Promise<Prestations[]> {
        const response = await api.get<any>(`${RESOURCE}/active`)
        return unwrapCollection<Prestations>(response?.data)
    },

    async getById(id: number): Promise<Prestations> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Prestations>(response?.data)
    },

    async create(payload: PrestationDto): Promise<Prestations> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Prestations>(response?.data)
    },

    async update(id: number, payload: Partial<PrestationDto>): Promise<Prestations> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Prestations>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },

    async toggleStatus(id: number, isActive: boolean): Promise<Prestations> {
        const response = await api.put<any>(`${RESOURCE}/${id}/status`, { is_active: isActive })
        return unwrapItem<Prestations>(response?.data)
    },
}
