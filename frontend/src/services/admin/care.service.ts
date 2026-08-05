import { PatientFlowService } from '@/services'

export const CareService = {
    getAll(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getCareExecutions(params, signal)
    },

    save(orderItemId: number, payload: Record<string, any>) {
        return PatientFlowService.saveCareExecution(orderItemId, payload)
    },
}
