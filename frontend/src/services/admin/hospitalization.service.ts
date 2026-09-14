import { api } from '@/services'

export const HospitalizationService = {
    async getRooms(unitId: number) {
        const response = (await api.get<any>('/admin/hospital-rooms', { params: { unit_id: unitId } })) as any
        return (response.data ?? response ?? []) as Array<any>
    },

    async createRoom(payload: { unit_id: number; code: string; name?: string | null; room_type?: string | null }) {
        const response = await api.post<any>('/admin/hospital-rooms', payload)
        return response.data ?? response
    },

    async createBed(roomId: number, payload: { code: string; status?: 'available' | 'maintenance' | 'inactive' }) {
        const response = await api.post<any>(`/admin/hospital-rooms/${roomId}/beds`, payload)
        return response.data ?? response
    },

    async updateBed(bedId: number, payload: { code?: string; status?: 'available' | 'maintenance' | 'inactive' }) {
        const response = await api.patch<any>(`/admin/hospital-beds/${bedId}`, payload)
        return response.data ?? response
    },

    async availableBeds(unitId: number) {
        const response = (await api.get<any>('/admin/hospital-beds/available', { params: { unit_id: unitId } })) as any
        return (response.data ?? response ?? []) as Array<{ id: number; code: string; status: string; room?: { code: string; name?: string | null } | null }>
    },

    async update(orderItemId: number, payload: { hospital_bed_id?: number | null; notes?: string | null }) {
        const response = (await api.put<any>(`/admin/hospitalizations/${orderItemId}`, payload)) as any
        return response.data ?? response
    },

    async discharge(orderItemId: number) {
        const response = (await api.post<any>(`/admin/hospitalizations/${orderItemId}/discharge`)) as any
        return response.data ?? response
    },
}