export type VisitStatusV2 = 'waiting' | 'in_progress' | 'completed' | 'cancelled'
export type OrderTypeV2 = 'CONSULTATION' | 'LAB' | 'IMAGING' | 'CARE' | 'PHARMACY' | 'SURGERY' | 'HOSPITALIZATION'
export type OrderPriorityV2 = 'routine' | 'urgent' | 'stat'
export type OrderStatusV2 = 'draft' | 'requested' | 'in_progress' | 'completed' | 'cancelled'
export type OrderItemWorkflowStatusV2 = 'created' | 'waiting_payment' | 'waiting_insurance' | 'ready' | 'in_progress' | 'completed' | 'cancelled'

export interface VisitV2Record {
    id: number
    patient_id: number
    reference: string
    status: VisitStatusV2
    arrival_at: string | null
    closed_at: string | null
    created_by: number
    notes: string | null
    created_at: string
    updated_at: string
    patient?: {
        id: number
        reference: string
        initials: string
        full_name: string
        gender: string | null
        birth_date: string | null
        phone: string | null
    }
    orders?: OrderV2Record[]
}

export interface OrderItemV2Record {
    id: number
    order_id: number
    prestation_unit_id: number
    quantity: number
    workflow_status: OrderItemWorkflowStatusV2
    billing_status: 'unpaid' | 'partially_paid' | 'paid' | 'exempted'
    performed_by: number | null
    performed_at: string | null
    cancelled_at: string | null
    notes: string | null
    prestation_unit?: {
        id: number
        prestation?: { id: number; name: string; type?: string | null }
        unit?: { id: number; name: string }
    }
}

export interface ConsultationDocumentRecord {
    id: number
    order_item_id: number
    doctor_id: number | null
    chief_complaint: string | null
    history: string | null
    physical_exam: string | null
    diagnostic: string | null
    treatment_plan: string | null
}

export interface LaboratorySpecimenRecord {
    id: number
    visit_id: number
    reference: string
    type: string | null
    container: string | null
    collected_by: number | null
    collected_at: string | null
    received_at: string | null
    status: string
    notes: string | null
    order_items?: OrderItemV2Record[]
}

export interface LaboratoryResultRecord {
    id: number
    order_item_id: number
    validated_by: number | null
    validated_at: string | null
    conclusion: string | null
    items?: Array<{
        id: number
        analyte_name: string
        value: string | null
        unit: string | null
        normal_range: string | null
        is_abnormal: boolean
        comment: string | null
    }>
}

export interface ImagingReportRecord {
    id: number
    order_item_id: number
    validated_by: number | null
    validated_at: string | null
    report: string | null
    attachments: string[] | null
}

export interface CareExecutionRecord {
    id: number
    order_item_id: number
    provider_id: number | null
    status: 'planned' | 'started' | 'completed' | 'cancelled'
    planned_at: string | null
    started_at: string | null
    completed_at: string | null
    details: string | null
}

export interface BillingItemRecord {
    id: number
    billing_id: number
    order_item_id: number
    quantity: number
    unit_price: number
    gross_amount: number
    insurance_amount: number
    patient_amount: number
    allocated_amount: number
    remaining_amount: number
    status: 'unpaid' | 'partially_paid' | 'paid' | 'exempted'
    order_item?: OrderItemV2Record
}

export interface BillingRecord {
    id: number
    visit_id: number
    reference: string
    status: 'draft' | 'issued' | 'partially_paid' | 'paid' | 'cancelled'
    issued_at: string | null
    total_amount: number
    patient_amount: number
    insurance_amount: number
    paid_amount: number
    balance_due: number
    notes: string | null
    items?: BillingItemRecord[]
}

export interface PaymentRecordV2 {
    id: number
    visit_id: number
    billing_id: number | null
    reference: string
    amount: number
    payer_type: 'patient' | 'insurance' | 'other'
    insurance_id: number | null
    payment_method: string | null
    paid_at: string | null
    notes: string | null
}

export interface PrescriptionRecordV2 {
    id: number
    visit_id: number
    order_id: number | null
    prescribed_by: number | null
    prescribed_at: string | null
    notes: string | null
    items?: Array<{
        id: number
        prescription_id: number
        medication_id: number | null
        medication_strength_id: number | null
        medication_route_id: number | null
        quantity: number
        dosage: string | null
        frequency: string | null
        duration: string | null
        instructions: string | null
        medication?: { id: number; name: string; code: string | null } | null
    }>
}

export interface DispensationRecordV2 {
    id: number
    prescription_id: number
    dispensed_by: number | null
    dispensed_at: string | null
    notes: string | null
}

export interface OrderV2Record {
    id: number
    visit_id: number
    parent_order_id: number | null
    source_unit_id: number | null
    destination_unit_id: number | null
    requested_by: number | null
    reference: string
    type: OrderTypeV2
    priority: OrderPriorityV2
    status: OrderStatusV2
    notes: string | null
    created_at: string
    updated_at: string
    items?: OrderItemV2Record[]
}

export interface OpenVisitPayload {
    patient_id: number
    arrival_at?: string | null
    notes?: string | null
    initial_orders?: Array<{
        destination_unit_id?: number | null
        type: OrderTypeV2
        priority?: OrderPriorityV2
        notes?: string | null
        items: Array<{
            prestation_unit_id: number
            quantity?: number
            notes?: string | null
        }>
    }>
}

export interface CreateOrderPayload {
    visit_id: number
    parent_order_id?: number | null
    source_unit_id?: number | null
    destination_unit_id?: number | null
    type: OrderTypeV2
    priority?: OrderPriorityV2
    notes?: string | null
    items: Array<{
        prestation_unit_id: number
        quantity?: number
        notes?: string | null
    }>
}

export interface VisitV2ListQuery {
    page?: number
    per_page?: number
    search?: string
    status?: VisitStatusV2 | ''
    date?: 'today' | ''
    patient_id?: number | null
    unit_id?: number | null
    order_type?: OrderTypeV2 | ''
}

export interface OrderV2ListQuery {
    page?: number
    per_page?: number
    visit_id?: number | null
    destination_unit_id?: number | null
    status?: OrderStatusV2 | ''
    type?: OrderTypeV2 | ''
}

export const VISIT_V2_STATUS_LABELS: Record<VisitStatusV2, string> = {
    waiting: 'En attente',
    in_progress: 'En cours',
    completed: 'Terminée',
    cancelled: 'Annulée',
}

export const ORDER_V2_TYPE_LABELS: Record<OrderTypeV2, string> = {
    CONSULTATION: 'Consultation',
    LAB: 'Laboratoire',
    IMAGING: 'Imagerie',
    CARE: 'Soins',
    PHARMACY: 'Pharmacie',
    SURGERY: 'Chirurgie',
    HOSPITALIZATION: 'Hospitalisation',
}
