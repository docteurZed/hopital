import { api } from '@/services'
import type { PaginationMeta, Medications, MedicationDto, MedicationListQuery } from '@/types'

const RESOURCE = '/admin/medications'

interface MedicationListStats {
    total: number
    active: number
    inactive: number
}

interface MedicationListPayload {
    data?: unknown
    meta?: PaginationMeta
    stats?: MedicationListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const MedicationsService = {
    async getAll(params: MedicationListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as MedicationListPayload

        return {
            data: unwrapCollection<Medications>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getActiveMedications(): Promise<Medications[]> {
        const response = await api.get<any>(`${RESOURCE}/active`)
        return unwrapCollection<Medications>(response?.data)
    },

    async searchActiveMedications(search = '', page = 1, perPage = 20, signal?: AbortSignal) {
        const response = (await api.get<any>(`${RESOURCE}/active`, {
            params: { search, page, per_page: perPage },
            signal,
        })) as any

        return {
            data: unwrapCollection<Medications>(response?.data),
            meta: response?.meta as PaginationMeta,
        }
    },

    async getById(id: number): Promise<Medications> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Medications>(response?.data)
    },

    async create(payload: MedicationDto): Promise<Medications> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Medications>(response?.data)
    },

    async update(id: number, payload: Partial<MedicationDto>): Promise<Medications> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Medications>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },

    async toggleStatus(id: number, isActive: boolean): Promise<Medications> {
        const response = await api.put<any>(`${RESOURCE}/${id}/status`, { is_active: isActive })
        return unwrapItem<Medications>(response?.data)
    },
}
