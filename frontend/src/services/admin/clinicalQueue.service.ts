import { api } from '@/services'
import type { OrderItem, PaginationMeta } from '@/types'

export type ClinicalModule = 'consultation' | 'laboratory' | 'imaging' | 'care' | 'hospitalization'

export const ClinicalQueueService = {
    async getQueue(module: ClinicalModule, params: Record<string, unknown> = {}) {
        const response = (await api.get<any>(`/admin/clinical-queues/${module}`, { params })) as any

        return {
            data: (response.data ?? []) as OrderItem[],
            meta: (response.meta ?? {
                current_page: 1,
                last_page: 1,
                per_page: 10,
                total: 0,
            }) as PaginationMeta,
        }
    },

    async getItem(module: ClinicalModule, orderItemId: number): Promise<OrderItem> {
        const response = (await api.get<any>(`/admin/clinical-queues/${module}/${orderItemId}`)) as any
        return response.data ?? response
    },
}