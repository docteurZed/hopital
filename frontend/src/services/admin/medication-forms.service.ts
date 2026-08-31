import { api } from '@/services'
import type {
    PaginationMeta,
    MedicationForms,
    MedicationFormDto,
    MedicationFormListQuery,
} from '@/types'

const RESOURCE = '/admin/medication-forms'

interface MedicationFormListStats {
    total: number
}

interface MedicationFormListPayload {
    data?: MedicationForms[]
    meta?: PaginationMeta
    stats?: MedicationFormListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const MedicationFormsService = {
    async getAll(params: MedicationFormListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as MedicationFormListPayload

        return {
            data: unwrapCollection<MedicationForms>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getTotalForms(): Promise<MedicationForms[]> {
        const response = await api.get<any>(`${RESOURCE}/all`)
        return unwrapCollection<MedicationForms>(response?.data)
    },

    async getById(id: number): Promise<MedicationForms> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<MedicationForms>(response?.data)
    },

    async create(payload: MedicationFormDto): Promise<MedicationForms> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<MedicationForms>(response?.data)
    },

    async update(id: number, payload: Partial<MedicationFormDto>): Promise<MedicationForms> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<MedicationForms>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },
}
