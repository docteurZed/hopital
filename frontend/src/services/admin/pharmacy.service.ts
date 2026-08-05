import { PatientFlowService } from '@/services'

export const PharmacyService = {
    getPrescriptions(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getPharmacyPrescriptions(params, signal)
    },

    createPrescription(payload: Record<string, any>) {
        return PatientFlowService.createPharmacyPrescription(payload)
    },

    getDispensations(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getPharmacyDispensations(params, signal)
    },

    createDispensation(prescriptionId: number, payload: Record<string, any>) {
        return PatientFlowService.createDispensation(prescriptionId, payload)
    },

    getStocks(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getPharmacyStocks(params, signal)
    },
}
