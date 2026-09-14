export interface CareExecutionRecord {
	id: number
	order_item_id: number
	clinical_form_template_id?: number | null
	clinical_form_template?: {
		id: number
		name: string
		description?: string | null
		sections: Array<{ id: number; label: string; description?: string | null; fields: Array<{ id: number; label: string; field_key: string; field_type: string; unit?: string | null; options?: string[]; is_required?: boolean }> }>
	} | null
	clinical_values?: Array<{ field_id: number; value: unknown }>
	care_plan?: {
		title?: string | null
		medication_source?: 'center' | 'patient' | null
		medication_name?: string | null
		medication?: { id: number; name?: string | null } | null
		frequency?: string | null
		instructions?: string | null
		occurrences?: Array<{ scheduled_at?: string | null; time_label?: string | null; dose?: string | null; instructions?: string | null }>
	} | null
	provider_id: number | null
	status: 'planned' | 'started' | 'completed' | 'cancelled'
	planned_at: string | null
	started_at: string | null
	completed_at: string | null
	created_at: string | null
	details: string | null
	patient_complaint: string | null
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
