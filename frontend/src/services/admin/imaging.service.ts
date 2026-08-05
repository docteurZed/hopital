import { PatientFlowService } from '@/services'

export const ImagingService = {
    getRequests(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getOrders({ ...params, type: 'IMAGING' }, signal)
    },

    getReports(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getImagingReports(params, signal)
    },

    saveReport(orderItemId: number, payload: Record<string, any>) {
        return PatientFlowService.saveImagingReport(orderItemId, payload)
    },

    validateReport(orderItemId: number) {
        return PatientFlowService.validateImagingReport(orderItemId)
    },
}
