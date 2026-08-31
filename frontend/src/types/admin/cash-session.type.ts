export type CashSessionStatus = 'open' | 'closed' | 'remitted'

export interface CashSessionRecord {
	id: number
	user_id: number
	unit_id: number | null
	status: CashSessionStatus
	opening_amount: number
	expected_amount: number
	declared_amount: number | null
	variance_amount: number | null
	opened_at: string
	closed_at: string | null
	remitted_at: string | null
	remitted_to: number | null
	notes: string | null
	closing_notes: string | null
	remittance_notes: string | null
	user?: { id: number; full_name?: string | null } | null
	unit?: { id: number; name: string } | null
	remitted_to_user?: { id: number; full_name?: string | null } | null
	payments?: Array<{
		id: number
		reference: string
		amount: number
		payer_type: string | null
		payment_method: string | null
		paid_at: string | null
		patient_name: string | null
		billing_reference: string | null
		recorded_by: string | null
	}>
}
