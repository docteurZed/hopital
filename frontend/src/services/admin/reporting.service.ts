import { api } from '@/services'

export interface ReportingOverview { period: { from: string; to: string }; patients_created: number; visits_opened: number; consultations_completed: number; laboratory_validated: number; imaging_validated: number; cares_completed: number; hospitalized_now: number; beds: { total: number; available: number; occupied: number; unavailable: number }; billed_amount: number; collected_amount: number; receivables: number; trends?: { monthly: Array<{ label: string; patients: number; visits: number }> } }

export const ReportingService = {
    async overview(params: Record<string, any> = {}) {
        const response = (await api.get<any>('/admin/reporting/overview', { params })) as any
        return (response?.data ?? response) as ReportingOverview
    },
}
