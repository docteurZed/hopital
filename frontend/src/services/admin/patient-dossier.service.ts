import { api } from '@/services'
import type { PaginationMeta } from '@/types'

function unwrapCollection<T>(payload: any): T[] {
    return Array.isArray(payload?.data) ? payload.data as T[] : []
}

function defaultMeta(): PaginationMeta {
    return { current_page: 1, last_page: 1, per_page: 10, total: 0 }
}

export const PatientDossierService = {
    async getSummary(patientId: number) {
        const response = (await api.get<any>(`/admin/patients/${patientId}/dossier/summary`)) as any
        return (response?.data ?? { visits_count: 0, consultations_count: 0, prescriptions_count: 0, laboratory_results_count: 0 }) as {
            visits_count: number
            consultations_count: number
            prescriptions_count: number
            laboratory_results_count: number
        }
    },

    async getConsultations(patientId: number, params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(`/admin/patients/${patientId}/dossier/consultations`, { params, signal })) as any
        return { data: unwrapCollection<any>(response), meta: response?.meta ?? defaultMeta() }
    },

    async getPrescriptions(patientId: number, params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(`/admin/patients/${patientId}/dossier/prescriptions`, { params, signal })) as any
        return { data: unwrapCollection<any>(response), meta: response?.meta ?? defaultMeta() }
    },

    async getLaboratoryResults(patientId: number, params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(`/admin/patients/${patientId}/dossier/laboratory-results`, { params, signal })) as any
        return { data: unwrapCollection<any>(response), meta: response?.meta ?? defaultMeta() }
    },

    async getImagingReports(patientId: number, params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = (await api.get<any>(`/admin/patients/${patientId}/dossier/imaging-reports`, { params, signal })) as any
        return { data: unwrapCollection<any>(response), meta: response?.meta ?? defaultMeta() }
    },
}
