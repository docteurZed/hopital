import { api } from '@/services'
import type {
    PaginationMeta,
    MedicationDcis,
    MedicationDciDto,
    MedicationDciListQuery,
} from '@/types'

const RESOURCE = '/admin/medication-dcis'

interface MedicationDciListStats {
    total: number
}

interface MedicationDciListPayload {
    data?: MedicationDcis[]
    meta?: PaginationMeta
    stats?: MedicationDciListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const MedicationDcisService = {
    async getAll(params: MedicationDciListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as MedicationDciListPayload

        return {
            data: unwrapCollection<MedicationDcis>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getTotalDcis(): Promise<MedicationDcis[]> {
        const response = await api.get<any>(`${RESOURCE}/all`)
        return unwrapCollection<MedicationDcis>(response?.data)
    },

    async getById(id: number): Promise<MedicationDcis> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<MedicationDcis>(response?.data)
    },

    async create(payload: MedicationDciDto): Promise<MedicationDcis> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<MedicationDcis>(response?.data)
    },

    async update(id: number, payload: Partial<MedicationDciDto>): Promise<MedicationDcis> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<MedicationDcis>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },
}
