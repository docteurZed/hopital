export interface ImagingReportRecord {
	id: number
	order_item_id: number
	validated_by: number | null
	validated_at: string | null
	report: string | null
	conclusion: string | null
	items?: Array<{
		id: number
		parameter_id: number | null
		parameter_key: string
		parameter_label: string
		value: string | null
		unit: string | null
	}>
	attachments: string[] | null
	validator?: { id: number; full_name?: string | null } | null
	order_item?: {
		id: number
		order?: {
			unit?: { id: number; name?: string | null } | null
			visit?: { id: number; patient?: { id: number; full_name?: string | null } | null } | null
		} | null
		prestation_unit?: { prestation?: { name?: string | null } | null } | null
	} | null
}
