import { api } from '@/services'
import type { ClinicalEpisode } from '@/types'

function unwrap<T>(response: any): T { return (response?.data ?? response) as T }

export const PatientJourneyService = {
    async getEpisodes(patientId: number): Promise<ClinicalEpisode[]> {
        return unwrap<ClinicalEpisode[]>(await api.get(`/admin/patients/${patientId}/episodes`))
    },
}