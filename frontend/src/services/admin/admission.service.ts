import { api } from '@/services'
import type { OpenVisitPayload } from '@/types'
import type { Visits } from '@/types'
import type { PatientContext } from '@/types'

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const AdmissionService = {
    async openVisit(payload: OpenVisitPayload): Promise<Visits> {
        const response = await api.post<any>('/admin/admission/visits', payload)
        return unwrapItem<Visits>(response?.data)
    },

    async getContext(patientId: number): Promise<PatientContext> {
        const response = await api.get<any>(`/admin/admission/context/${patientId}`)
        return unwrapItem<PatientContext>(response?.data)
    },
}
