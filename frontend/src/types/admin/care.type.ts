export interface CareExecutionRecord {
	id: number
	order_item_id: number
	provider_id: number | null
	status: 'planned' | 'started' | 'completed' | 'cancelled'
	planned_at: string | null
	started_at: string | null
	completed_at: string | null
	details: string | null
	dose: string | null
	has_incident: boolean
	incident_notes: string | null
	cancelled_at: string | null
	cancellation_reason: string | null
	provider?: { id: number; full_name?: string | null } | null
	cancelled_by?: { id: number; full_name?: string | null } | null
	order_item?: {
		id: number
		order?: {
			unit?: { id: number; name?: string | null } | null
			visit?: { id: number; patient?: { id: number; full_name?: string | null } | null } | null
		} | null
		prestation_unit?: { prestation?: { name?: string | null } | null } | null
	} | null
}
