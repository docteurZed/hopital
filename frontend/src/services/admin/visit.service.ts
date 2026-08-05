import { PatientFlowService } from '@/services'
import type { VisitV2ListQuery, VisitV2Record } from '@/types'

export const VisitService = {
    getAll(params: VisitV2ListQuery = {}, signal?: AbortSignal) {
        return PatientFlowService.getVisits(params, signal)
    },

    getById(id: number): Promise<VisitV2Record> {
        return PatientFlowService.getVisit(id)
    },

    update(id: number, payload: Partial<VisitV2Record>): Promise<VisitV2Record> {
        return PatientFlowService.updateVisit(id, payload)
    },

    close(id: number): Promise<VisitV2Record> {
        return PatientFlowService.closeVisit(id)
    },

    cancel(id: number): Promise<VisitV2Record> {
        return PatientFlowService.cancelVisit(id)
    },
}
