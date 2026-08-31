import { api } from '@/services'
import type { OpenVisitPayload, PaginationMeta, PatientContext, VisitDto, Visits, VisitListQuery } from '@/types'

const RESOURCE = '/admin/visits'

interface VisitListStats {
    total: number
    today_visits: number
    today_waiting_visits: number
}

interface VisitListPayload {
    data?: unknown
    meta?: PaginationMeta
    stats?: VisitListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const VisitsService = {
    async getAll(params: VisitListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as VisitListPayload

        return {
            data: unwrapCollection<Visits>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getById(id: number): Promise<Visits> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Visits>(response?.data)
    },

    async getPatientContext(patientId: number): Promise<PatientContext> {
        const response = await api.get<any>(`${RESOURCE}/context/${patientId}`)
        return unwrapItem<PatientContext>(response?.data)
    },

    async create(payload: OpenVisitPayload): Promise<Visits> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Visits>(response?.data)
    },

    // async update(id: number, payload: Partial<VisitDto>): Promise<Visits> {
    //     const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
    //     return unwrapItem<Visits>(response?.data)
    // },

    async close(id: number): Promise<Visits> {
        const response = await api.post<any>(`${RESOURCE}/${id}/close`)
        return unwrapItem<Visits>(response?.data)
    },

    async cancel(id: number): Promise<Visits> {
        const response = await api.post<any>(`${RESOURCE}/${id}/cancel`)
        return unwrapItem<Visits>(response?.data)
    },
}
    