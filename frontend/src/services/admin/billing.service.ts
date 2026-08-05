import { PatientFlowService } from '@/services'

export const BillingService = {
    getBills(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getBillings(params, signal)
    },

    generateBill(payload: { visit_id: number; context?: string; notes?: string | null }) {
        return PatientFlowService.generateBilling(payload)
    },

    issueBill(id: number) {
        return PatientFlowService.issueBilling(id)
    },

    getPayments(params: Record<string, any> = {}, signal?: AbortSignal) {
        return PatientFlowService.getPayments(params, signal)
    },

    registerPayment(id: number, payload: Record<string, any>) {
        return PatientFlowService.payBilling(id, payload)
    },
}
