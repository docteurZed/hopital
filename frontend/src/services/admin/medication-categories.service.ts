import { api } from '@/services'
import type {
    PaginationMeta,
    MedicationCategories,
    MedicationCategoryDto,
    MedicationCategoryListQuery,
} from '@/types'

const RESOURCE = '/admin/medication-categories'

interface MedicationCategoryListStats {
    total: number
}

interface MedicationCategoryListPayload {
    data?: MedicationCategories[]
    meta?: PaginationMeta
    stats?: MedicationCategoryListStats | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const MedicationCategoriesService = {
    async getAll(params: MedicationCategoryListQuery = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(RESOURCE, {
            params,
            signal,
        })) as unknown as MedicationCategoryListPayload

        return {
            data: unwrapCollection<MedicationCategories>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getTotalCategories(): Promise<MedicationCategories[]> {
        const response = await api.get<any>(`${RESOURCE}/all`)
        return unwrapCollection<MedicationCategories>(response?.data)
    },

    async getById(id: number): Promise<MedicationCategories> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<MedicationCategories>(response?.data)
    },

    async create(payload: MedicationCategoryDto): Promise<MedicationCategories> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<MedicationCategories>(response?.data)
    },

    async update(
        id: number,
        payload: Partial<MedicationCategoryDto>,
    ): Promise<MedicationCategories> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<MedicationCategories>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },
}
