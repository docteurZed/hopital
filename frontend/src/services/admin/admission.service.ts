import { PatientFlowService } from '@/services'
import type { OpenVisitPayload, VisitV2Record } from '@/types'

export const AdmissionService = {
    openVisit(payload: OpenVisitPayload): Promise<VisitV2Record> {
        return PatientFlowService.openVisit(payload)
    },
}
