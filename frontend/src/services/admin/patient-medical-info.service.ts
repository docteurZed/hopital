import { api } from '@/services'
import type { PatientMedicalInfoValue } from '@/types'

function unwrapCollection<T>(payload: any): T[] {
    return Array.isArray(payload?.data) ? payload.data as T[] : []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const PatientMedicalInfoService = {
    async getValues(patientId: number): Promise<PatientMedicalInfoValue[]> {
        const response = await api.get<any>(`/admin/patients/${patientId}/medical-infos`)
        return unwrapCollection<PatientMedicalInfoValue>(response)
    },

    async saveValue(patientId: number, medicalInfoId: number, payload: { value: any; comment?: string | null }): Promise<PatientMedicalInfoValue> {
        const response = await api.put<any>(`/admin/patients/${patientId}/medical-infos/${medicalInfoId}`, payload)
        return unwrapItem<PatientMedicalInfoValue>(response)
    },

    async deleteValue(patientId: number, medicalInfoId: number): Promise<void> {
        await api.delete(`/admin/patients/${patientId}/medical-infos/${medicalInfoId}`)
    },
}
