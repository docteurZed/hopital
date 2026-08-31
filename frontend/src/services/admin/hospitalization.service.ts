import { api } from '@/services'

export const HospitalizationService = {
    async update(orderItemId: number, payload: { room?: string | null; bed?: string | null; notes?: string | null }) {
        const response = (await api.put<any>(`/admin/hospitalizations/${orderItemId}`, payload)) as any
        return response.data ?? response
    },

    async discharge(orderItemId: number) {
        const response = (await api.post<any>(`/admin/hospitalizations/${orderItemId}/discharge`)) as any
        return response.data ?? response
    },
}