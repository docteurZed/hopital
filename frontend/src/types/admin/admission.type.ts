import type { OrderType, CreateOrderPayload } from './orders.type'

export interface OpenVisitPayload {
	patient_id: number
	episode_of_care_id?: number | null
	encounter_type?: 'initial' | 'follow_up' | 'referral' | 'emergency'
	follow_up_of_encounter_id?: number | null
	arrival_at?: string | null
	notes?: string | null
	initial_orders?: Array<{
		destination_unit_id?: number | null
		type: OrderType
		priority?: CreateOrderPayload['priority']
		notes?: string | null
		items: CreateOrderPayload['items']
	}>
}

export interface PatientContext {
	patient: import('./patients.type').Patients
	active_visit: import('./visits.type').Visits | null
	open_episodes: EpisodeOfCare[]
}

export interface EpisodeOfCare {
	id: number
	patient_id: number
	status: 'open' | 'closed' | 'suspended'
	reason: string | null
	opened_at: string | null
	encounters: EncounterSummary[]
}

export interface EncounterSummary {
	id: number
	type: 'initial' | 'follow_up' | 'referral' | 'emergency'
	status: 'scheduled' | 'in_progress' | 'completed' | 'cancelled'
	created_at: string
	consultation?: { id: number; chief_complaint: string | null } | null
}

export type { OrderType }
