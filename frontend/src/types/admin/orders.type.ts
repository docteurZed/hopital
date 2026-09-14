export type OrderPriority = 'routine' | 'urgent'
export type OrderStatus = 'draft' | 'requested' | 'in_progress' | 'completed' | 'cancelled'
export type OrderType = 'CONSULTATION' | 'LAB' | 'IMAGING' | 'CARE' | 'PHARMACY' | 'SURGERY' | 'HOSPITALIZATION'
export type OrderItemWorkflowStatus =
    | 'created'
    | 'waiting_payment'
    | 'waiting_insurance'
    | 'ready'
    | 'in_progress'
    | 'completed'
    | 'cancelled'

export interface OrderItem {
    id: number
    order_id: number
    prestation_unit_id: number | null
    prescription_item_id?: number | null
    notes: string | null
    workflow_status: OrderItemWorkflowStatus
    created_at?: string
    updated_at?: string
    billing_status: 'unpaid' | 'partially_paid' | 'paid' | 'exempted' | null
    laboratory_specimens?: Array<{
        id: number
        reference: string
        type: string | null
        container: string | null
        status: string
    }>
    prestation_unit?: {
        id: number
        has_price?: boolean | null
        prestation?: {
            id: number
            name: string
            type?: string | null
            module_type?: string | null
            exam_parameters?: Array<{
                id: number
                field_key: string
                label: string
                field_type: 'text' | 'number' | 'boolean' | 'select'
                options: string[]
                unit: string | null
                reference_min: number | null
                reference_max: number | null
                is_required: boolean
                sort_order: number
            }>
        }
        unit?: { id: number; name: string }
    }
    prescription_item?: {
        id: number
        prescription_id?: number | null
        medication_id: number | null
        medication_name: string | null
        quantity: number | null
        dosage: string | null
        frequency: string | null
        duration: string | null
        instructions: string | null
        medication?: { id: number; code?: string | null; brand?: { name?: string | null } | null; dci?: { name?: string | null } | null } | null
    } | null
    order?: {
        id: number
        reference: string
        priority: OrderPriority
        created_at?: string
        updated_at?: string
        unit?: { id: number; name: string } | null
        visit?: {
            id: number
            arrival_at?: string | null
            patient?: { id: number; full_name?: string | null } | null
        } | null
    } | null
    care_execution?: {
        id: number
        provider_id: number | null
        clinical_form_template_id?: number | null
        clinical_form_template?: { id: number; name: string; description?: string | null; sections: Array<{ id: number; label: string; description?: string | null; fields: Array<{ id: number; label: string; field_key: string; field_type: string; unit?: string | null; options?: string[]; is_required?: boolean }> }> } | null
        clinical_values?: Array<{ field_id: number; value: unknown }>
        care_plan?: { title?: string | null; medication_source?: 'center' | 'patient' | null; medication_name?: string | null; medication?: { id: number; name?: string | null } | null; frequency?: string | null; instructions?: string | null; occurrences?: Array<{ scheduled_at?: string | null; time_label?: string | null; dose?: string | null; instructions?: string | null }> } | null
        status: 'planned' | 'started' | 'completed' | 'cancelled'
        planned_at?: string | null
        started_at?: string | null
        completed_at?: string | null
        details: string | null
        patient_complaint?: string | null
        dose?: string | null
        has_incident?: boolean
        incident_notes?: string | null
        cancelled_at?: string | null
        cancellation_reason?: string | null
        provider?: { id: number; full_name?: string | null } | null
    } | null
    imaging_report?: {
        id: number
        report: string | null
        conclusion: string | null
        validated_at: string | null
        items?: Array<{
            id: number
            parameter_id: number | null
            parameter_key: string
            parameter_label: string
            value: string | null
            unit: string | null
        }>
    } | null
    laboratory_result?: {
        id: number
        conclusion: string | null
        validated_at: string | null
        items?: Array<{
            analyte_name: string
            value: string | null
            unit: string | null
            normal_range: string | null
            is_abnormal: boolean
            comment: string | null
        }>
    } | null
    hospitalization?: {
        id: number
        room: string | null
        bed: string | null
        hospital_bed_id?: number | null
        hospital_bed?: { id: number; code: string; room?: string | null } | null
        status: 'admitted' | 'discharged' | 'cancelled'
        notes: string | null
        admitted_at: string | null
        discharged_at: string | null
        responsible_doctor?: { full_name?: string | null } | null
    } | null
}

export interface Order {
    id: number
    visit_id: number
    unit_id: number | null
    type?: OrderType | null
    reference: string
    priority: OrderPriority
    status: OrderStatus
    notes: string | null
    created_at: string
    updated_at: string
    items?: OrderItem[]
}

export interface CreateOrderPayload {
    visit_id?: number
    unit_id?: number | null
    type?: OrderType
    priority?: OrderPriority
    notes?: string | null
    items: Array<{
        prestation_unit_id: number
        notes?: string | null
    }>
}

export interface OrderDto extends CreateOrderPayload {}

export interface OrderListQuery {
    page?: number
    per_page?: number
    visit_id?: number | null
    unit_id?: number | null
    status?: OrderStatus | ''
}

export const ORDER_TYPE_LABELS: Record<OrderType, string> = {
    CONSULTATION: 'Consultation',
    LAB: 'Laboratoire',
    IMAGING: 'Imagerie',
    CARE: 'Soins',
    PHARMACY: 'Pharmacie',
    SURGERY: 'Chirurgie',
    HOSPITALIZATION: 'Hospitalisation',
}

export const ORDER_STATUS_LABELS: Record<OrderStatus, string> = {
    draft: 'Brouillon',
    requested: 'Demandé',
    in_progress: 'En cours',
    completed: 'Terminé',
    cancelled: 'Annulé',
}

export const ORDER_ITEM_WORKFLOW_STATUS_LABELS: Record<OrderItemWorkflowStatus, string> = {
    created: 'Créé',
    waiting_payment: 'En attente de paiement',
    waiting_insurance: "En attente d'assurance",
    ready: 'Prêt',
    in_progress: 'En cours',
    completed: 'Terminé',
    cancelled: 'Annulé',
}
