import { api } from '@/services'
import type {
    BillingRecord,
    CareExecutionRecord,
    ConsultationDocumentRecord,
    CreateOrderPayload,
    DispensationRecordV2,
    ImagingReportRecord,
    LaboratoryResultRecord,
    LaboratorySpecimenRecord,
    OpenVisitPayload,
    OrderV2ListQuery,
    OrderV2Record,
    PaymentRecordV2,
    VisitV2ListQuery,
    VisitV2Record,
    PaginationMeta,
    PrescriptionRecordV2,
    PatientDto,
} from '@/types'

// Contexte patient renvoyé par /admin/admission/context/{patient}
export interface PatientContextRecord {
    patient: PatientDto
    active_visit: VisitV2Record | null
}

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const PatientFlowService = {
    async openVisit(payload: OpenVisitPayload): Promise<VisitV2Record> {
        const response = await api.post<any>('/admin/admission/visits', payload)
        return unwrapItem<VisitV2Record>(response?.data)
    },

    async getVisits(params: VisitV2ListQuery = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/visits', { params, signal })

        return {
            data: unwrapCollection<VisitV2Record>(response?.data),
            meta: (response?.meta ?? {}) as PaginationMeta,
            extra: {
                stats: response?.stats ?? null,
            },
        }
    },

    async getVisit(id: number): Promise<VisitV2Record> {
        const response = await api.get<any>(`/admin/visits/${id}`)
        return unwrapItem<VisitV2Record>(response?.data)
    },

    async getContext(patientId: number): Promise<PatientContextRecord> {
        const response = await api.get<any>(`/admin/admission/context/${patientId}`)
        return unwrapItem<PatientContextRecord>(response?.data)
    },

    async updateVisit(id: number, payload: Partial<VisitV2Record>): Promise<VisitV2Record> {
        const response = await api.put<any>(`/admin/visits/${id}`, payload)
        return unwrapItem<VisitV2Record>(response?.data)
    },

    async closeVisit(id: number): Promise<VisitV2Record> {
        const response = await api.post<any>(`/admin/visits/${id}/close`)
        return unwrapItem<VisitV2Record>(response?.data)
    },

    async cancelVisit(id: number): Promise<VisitV2Record> {
        const response = await api.post<any>(`/admin/visits/${id}/cancel`)
        return unwrapItem<VisitV2Record>(response?.data)
    },

    async getOrders(params: OrderV2ListQuery = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/orders', { params, signal })

        return {
            data: unwrapCollection<OrderV2Record>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },

    async getOrder(id: number): Promise<OrderV2Record> {
        const response = await api.get<any>(`/admin/orders/${id}`)
        return unwrapItem<OrderV2Record>(response?.data)
    },

    async createOrder(payload: CreateOrderPayload): Promise<OrderV2Record> {
        const response = await api.post<any>('/admin/orders', payload)
        return unwrapItem<OrderV2Record>(response?.data)
    },

    async updateOrder(id: number, payload: Partial<OrderV2Record>): Promise<OrderV2Record> {
        const response = await api.put<any>(`/admin/orders/${id}`, payload)
        return unwrapItem<OrderV2Record>(response?.data)
    },

    async getBillings(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/billings', { params, signal })
        return {
            data: unwrapCollection<BillingRecord>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },

    async generateBilling(payload: {
        visit_id: number
        context?: string
        notes?: string | null
    }): Promise<BillingRecord> {
        const response = await api.post<any>('/admin/billings', payload)
        return unwrapItem<BillingRecord>(response?.data)
    },

    async issueBilling(id: number): Promise<BillingRecord> {
        const response = await api.post<any>(`/admin/billings/${id}/issue`)
        return unwrapItem<BillingRecord>(response?.data)
    },

    async payBilling(id: number, payload: Record<string, any>): Promise<any> {
        const response = await api.post<any>(`/admin/billings/${id}/payments`, payload)
        return unwrapItem<any>(response?.data)
    },

    async getPayments(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/payments', { params, signal })
        return {
            data: unwrapCollection<PaymentRecordV2>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },

    async saveConsultation(
        orderItemId: number,
        payload: Record<string, any>,
    ): Promise<ConsultationDocumentRecord> {
        const response = await api.post<any>(
            `/admin/order-items/${orderItemId}/consultation`,
            payload,
        )
        return unwrapItem<ConsultationDocumentRecord>(response?.data)
    },

    async getLaboratorySpecimens(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/laboratory/specimens', { params, signal })
        return {
            data: unwrapCollection<LaboratorySpecimenRecord>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },

    async createLaboratorySpecimen(
        payload: Record<string, any>,
    ): Promise<LaboratorySpecimenRecord> {
        const response = await api.post<any>('/admin/laboratory/specimens', payload)
        return unwrapItem<LaboratorySpecimenRecord>(response?.data)
    },

    async getLaboratoryResults(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/laboratory/results', { params, signal })
        return {
            data: unwrapCollection<LaboratoryResultRecord>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },

    async saveLaboratoryResult(
        orderItemId: number,
        payload: Record<string, any>,
    ): Promise<LaboratoryResultRecord> {
        const response = await api.put<any>(`/admin/laboratory/results/${orderItemId}`, payload)
        return unwrapItem<LaboratoryResultRecord>(response?.data)
    },

    async validateLaboratoryResult(orderItemId: number): Promise<LaboratoryResultRecord> {
        const response = await api.post<any>(`/admin/laboratory/results/${orderItemId}/validate`)
        return unwrapItem<LaboratoryResultRecord>(response?.data)
    },

    async getImagingReports(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/imaging/reports', { params, signal })
        return {
            data: unwrapCollection<ImagingReportRecord>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },

    async saveImagingReport(
        orderItemId: number,
        payload: Record<string, any>,
    ): Promise<ImagingReportRecord> {
        const response = await api.put<any>(`/admin/imaging/reports/${orderItemId}`, payload)
        return unwrapItem<ImagingReportRecord>(response?.data)
    },

    async validateImagingReport(orderItemId: number): Promise<ImagingReportRecord> {
        const response = await api.post<any>(`/admin/imaging/reports/${orderItemId}/validate`)
        return unwrapItem<ImagingReportRecord>(response?.data)
    },

    async getCareExecutions(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/care-executions', { params, signal })
        return {
            data: unwrapCollection<CareExecutionRecord>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },

    async saveCareExecution(
        orderItemId: number,
        payload: Record<string, any>,
    ): Promise<CareExecutionRecord> {
        const response = await api.put<any>(`/admin/care-executions/${orderItemId}`, payload)
        return unwrapItem<CareExecutionRecord>(response?.data)
    },

    async getPharmacyPrescriptions(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/pharmacy/prescriptions', { params, signal })
        return {
            data: unwrapCollection<PrescriptionRecordV2>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },

    async createPharmacyPrescription(payload: Record<string, any>): Promise<PrescriptionRecordV2> {
        const response = await api.post<any>('/admin/pharmacy/prescriptions', payload)
        return unwrapItem<PrescriptionRecordV2>(response?.data)
    },

    async getPharmacyDispensations(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/pharmacy/dispensations', { params, signal })
        return {
            data: unwrapCollection<DispensationRecordV2>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },

    async createDispensation(
        prescriptionId: number,
        payload: Record<string, any>,
    ): Promise<DispensationRecordV2> {
        const response = await api.post<any>(
            `/admin/pharmacy/prescriptions/${prescriptionId}/dispensations`,
            payload,
        )
        return unwrapItem<DispensationRecordV2>(response?.data)
    },

    async getPharmacyStocks(params: Record<string, any> = {}, signal?: AbortSignal) {
        const response = await api.get<any>('/admin/pharmacy/stocks', { params, signal })
        return {
            data: unwrapCollection<any>(response?.data),
            meta: (response?.data?.meta ?? {}) as PaginationMeta,
        }
    },
}