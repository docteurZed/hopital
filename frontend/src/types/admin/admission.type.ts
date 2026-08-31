import type { OrderType, CreateOrderPayload } from './orders.type'

export interface OpenVisitPayload {
	patient_id: number
	arrival_at?: string | null
	notes?: string | null
	initial_orders?: Array<Omit<CreateOrderPayload, 'visit_id'>>
}

export interface PatientContext {
	patient: import('./patients.type').Patients
	active_visit: import('./visits.type').Visits | null
}

export type { OrderType }
