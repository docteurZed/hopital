import { PatientFlowService } from '@/services'

export const LaboratoryService = {
    getRequests(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getOrders({ ...params, type: 'LAB' }, signal)
    },

    getSpecimens(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getLaboratorySpecimens(params, signal)
    },

    createSpecimen(payload: Record<string, any>) {
        return PatientFlowService.createLaboratorySpecimen(payload)
    },

    getResults(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getLaboratoryResults(params, signal)
    },

    saveResult(orderItemId: number, payload: Record<string, any>) {
        return PatientFlowService.saveLaboratoryResult(orderItemId, payload)
    },

    validateResult(orderItemId: number) {
        return PatientFlowService.validateLaboratoryResult(orderItemId)
    },
}
