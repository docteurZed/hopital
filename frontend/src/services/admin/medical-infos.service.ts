import { api } from '@/services'
import type { PaginationMeta, MedicalInfos, MedicalInfosDto, MedicalInfosListQuery } from '@/types'

const RESOURCE = '/admin/medical-infos'

interface MedicalInfoListStats {
    total: number
    active: number
    inactive: number
}

interface MedicalInfoListPayload {
    data?: unknown
    meta?: PaginationMeta
    stats?: MedicalInfoListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const MedicalInfosService = {
    async getAll(params: MedicalInfosListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as MedicalInfoListPayload

        return {
            data: unwrapCollection<MedicalInfos>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getActiveMedicalInfos(): Promise<MedicalInfos[]> {
        const response = await api.get<any>(`${RESOURCE}/active`)
        return unwrapCollection<MedicalInfos>(response?.data)
    },

    async getById(id: number): Promise<MedicalInfos> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<MedicalInfos>(response?.data)
    },

    async create(payload: MedicalInfosDto): Promise<MedicalInfos> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<MedicalInfos>(response?.data)
    },

    async update(id: number, payload: Partial<MedicalInfosDto>): Promise<MedicalInfos> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<MedicalInfos>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },

    async toggleStatus(id: number, isActive: boolean): Promise<MedicalInfos> {
        const response = await api.put<any>(`${RESOURCE}/${id}/status`, { is_active: isActive })
        return unwrapItem<MedicalInfos>(response?.data)
    },
}
