export type VisitStatus = 'waiting' | 'in_progress' | 'completed' | 'cancelled'

export interface Visits {
    id: number
    patient_id: number
    reference: string
    status: VisitStatus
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
    // orders?: OrderV2Record[]
}

export interface VisitDto {
    patient_id: number
    arrival_at?: string | null
    notes?: string | null
    // initial_orders?: Array<{
    //     destination_unit_id?: number | null
    //     type: OrderTypeV2
    //     priority?: OrderPriorityV2
    //     notes?: string | null
    //     items: Array<{
    //         prestation_unit_id: number
    //         quantity?: number
    //         notes?: string | null
    //     }>
    // }>
}


export interface VisitListQuery {
    page?: number
    per_page?: number
    search?: string
    status?: VisitStatus | ''
    date?: 'today' | ''
    patient_id?: number | null
    unit_id?: number | null
    // order_type?: OrderTypeV2 | ''
}

export const VISIT_V2_STATUS_LABELS: Record<VisitStatus, string> = {
    waiting: 'En attente',
    in_progress: 'En cours',
    completed: 'Terminée',
    cancelled: 'Annulée',
}
