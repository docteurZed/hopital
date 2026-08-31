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
	collection_date?: string | null
	visit?: { id: number; patient?: { full_name?: string | null } | null } | null
	collector?: { id: number; full_name?: string | null } | null
	order_items?: Array<{
		id: number
		prestation_unit?: { prestation?: { name?: string | null } | null } | null
	}>
}

export interface LaboratoryResultRecord {
	id: number
	order_item_id: number
	validated_by: number | null
	validated_at: string | null
	conclusion: string | null
	status?: string
	validator?: { id: number; full_name?: string | null } | null
	order_item?: {
		id: number
		order?: { id: number; visit?: { id: number; patient?: { id: number; full_name?: string | null } | null } | null } | null
		prestation_unit?: { prestation?: { name?: string | null } | null; unit?: { name?: string | null } | null } | null
	} | null
	items?: Array<{
		id: number
		analyte_name: string
		value: string | null
		unit: string | null
		normal_range: string | null
		reference_min: number | null
		reference_max: number | null
		reference_text: string | null
		is_abnormal: boolean
		comment: string | null
	}>
}
