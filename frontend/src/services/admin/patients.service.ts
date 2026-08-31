import { api } from '@/services'
import type { PaginationMeta, Patients, PatientDto, PatientListQuery } from '@/types'

const RESOURCE = '/admin/patients'

interface PatientListStats {
    total: number
    has_insurance: number
    no_insurance: number
}

interface PatientListPayload {
    data?: unknown
    meta?: PaginationMeta
    stats?: PatientListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const PatientsService = {
    async getAll(params: PatientListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as PatientListPayload

        return {
            data: unwrapCollection<Patients>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getById(id: number): Promise<Patients> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Patients>(response?.data)
    },

    async create(payload: PatientDto): Promise<Patients> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Patients>(response?.data)
    },

    async search(q: string, signal?: AbortSignal): Promise<Patients[]> {
        const response = await api.get<any>('/patients/search', {
            params: { q },
            signal,
        })

        return unwrapCollection<Patients>(response?.data)
    },

    async update(id: number, payload: Partial<PatientDto>): Promise<Patients> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Patients>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },
}
    