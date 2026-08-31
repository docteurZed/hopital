import { api } from '@/services'

export const ConsultationService = {
    async queue(params: Record<string, any> = {}) {
        const response = (await api.get<any>('/admin/consultations/queue', { params })) as any
        return {
            data: (response.data ?? []) as any[],
            meta: response.meta ?? {},
        }
    },

    async start(orderItemId: number): Promise<any> {
        const response = (await api.post<any>(`/admin/order-items/${orderItemId}/consultation/start`)) as any
        return response.data ?? response
    },

    async getByOrderItem(orderItemId: number): Promise<any> {
        const response = (await api.get<any>(`/admin/order-items/${orderItemId}/consultation`)) as any
        return response.data ?? response
    },

    async save(orderItemId: number, payload: Record<string, any>): Promise<any> {
        const response = (await api.post<any>(`/admin/order-items/${orderItemId}/consultation`, payload)) as any
        return response.data ?? response
    },

    async complete(orderItemId: number): Promise<any> {
        const response = (await api.post<any>(`/admin/order-items/${orderItemId}/consultation/complete`)) as any
        return response.data ?? response
    },
}
