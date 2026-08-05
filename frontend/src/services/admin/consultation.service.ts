import { PatientFlowService } from '@/services'
import type { ConsultationDocumentRecord } from '@/types'

export const ConsultationService = {
    save(orderItemId: number, payload: Record<string, any>): Promise<ConsultationDocumentRecord> {
        return PatientFlowService.saveConsultation(orderItemId, payload)
    },
}
