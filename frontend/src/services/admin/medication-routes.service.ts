import { api } from '@/services'
import type {
    PaginationMeta,
    MedicationRoutes,
    MedicationRouteDto,
    MedicationRouteListQuery,
} from '@/types'

const RESOURCE = '/admin/medication-routes'

interface MedicationRouteListStats {
    total: number
}

interface MedicationRouteListPayload {
    data?: MedicationRoutes[]
    meta?: PaginationMeta
    stats?: MedicationRouteListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const MedicationRoutesService = {
    async getAll(params: MedicationRouteListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as MedicationRouteListPayload

        return {
            data: unwrapCollection<MedicationRoutes>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getTotalRoutes(): Promise<MedicationRoutes[]> {
        const response = await api.get<any>(`${RESOURCE}/all`)
        return unwrapCollection<MedicationRoutes>(response?.data)
    },

    async getById(id: number): Promise<MedicationRoutes> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<MedicationRoutes>(response?.data)
    },

    async create(payload: MedicationRouteDto): Promise<MedicationRoutes> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<MedicationRoutes>(response?.data)
    },

    async update(id: number, payload: Partial<MedicationRouteDto>): Promise<MedicationRoutes> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<MedicationRoutes>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },
}
