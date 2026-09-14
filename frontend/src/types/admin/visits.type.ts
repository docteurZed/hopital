export type VisitStatus = 'waiting' | 'in_progress' | 'completed' | 'cancelled'

import type { Order } from './orders.type'
import type { PatientInsurance } from './patients.type'

export interface Visits {
    id: number
    patient_id: number
    encounter_id: number | null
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
        insurances?: PatientInsurance[]
    }
    encounter?: {
        id: number
        episode_of_care_id: number
        type: 'initial' | 'follow_up' | 'referral' | 'emergency'
        status: 'scheduled' | 'in_progress' | 'completed' | 'cancelled'
    }
    orders?: Order[]
}

export interface VisitDto {
    patient_id: number
    arrival_at?: string | null
    closed_at?: string | null
    notes?: string | null
}

export interface VisitListQuery {
    page?: number
    per_page?: number
    search?: string
    status?: VisitStatus | ''
    date?: 'today' | ''
    patient_id?: number | null
    unit_id?: number | null
}

export const VISIT_STATUS_LABELS: Record<VisitStatus, string> = {
    waiting: 'En attente',
    in_progress: 'En cours',
    completed: 'Terminée',
    cancelled: 'Annulée',
}
