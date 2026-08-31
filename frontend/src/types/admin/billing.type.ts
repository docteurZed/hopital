export interface BillingRecord {
	id: number
	visit_id: number
	reference: string
	status: 'draft' | 'issued' | 'partially_paid' | 'paid' | 'cancelled'
	issued_at: string | null
	cancelled_at: string | null
	cancelled_by: number | null
	total_amount: number
	patient_amount: number
	insurance_amount: number
	patient_balance_due: number
	insurance_balance_due: number
	paid_amount: number
	balance_due: number
	notes: string | null
	visit?: {
		id: number
		patient?: {
			id: number
			full_name: string
			insurances?: Array<{
				id: number
				insurance_name?: string
				reference: string
				is_primary: boolean
				is_active: boolean
				valid_from: string | null
				valid_until: string | null
			}>
		}
	}
	items?: BillingItem[]
	payments?: PaymentRecord[]
}

export type BillingStatus = BillingRecord['status']

export interface BillingItem {
	id: number
	billing_id: number
	order_item_id: number
	prestation_unit_price_id: number | null
	label: string | null
	quantity: number
	unit_price: number
	gross_amount: number
	pbr: number | null
	coverage_type: 'percentage' | 'fixed_amount' | null
	coverage_value: number | null
	insurance_id: number | null
	insurance_rate: number | null
	insurance_amount: number
	patient_amount: number
	allocated_amount: number
	remaining_amount: number
	remaining_patient_amount: number
	remaining_insurance_amount: number
	status: 'unpaid' | 'partially_paid' | 'paid' | 'exempted'
	order_item?: {
		prescription_item?: import('./orders.type').OrderItem['prescription_item']
		prestation_unit?: {
			prestation?: { name?: string }
			unit?: { name?: string }
		}
	}
	insurance?: {
		id: number
		code?: string | null
		name: string
	} | null
}

export const BILLING_DOCUMENT_STATUS_LABELS: Record<BillingStatus, string> = {
	draft: 'Brouillon',
	issued: 'Émise',
	partially_paid: 'Partiellement payée',
	paid: 'Payée',
	cancelled: 'Annulée',
}

export interface PaymentRecord {
	id: number
	visit_id: number
	billing_id: number | null
	reference: string
	amount: number
	payer_type: 'patient' | 'insurance' | 'other'
	insurance_id: number | null
	payment_method: string | null
	paid_at: string | null
	notes: string | null
	created_at?: string
	visit?: { id: number; patient?: { id: number; full_name?: string | null } | null } | null
	billing?: { id: number; reference: string } | null
	recorder?: { id: number; full_name?: string | null } | null
}

export interface PaymentResult {
	payment: PaymentRecord
	billing: BillingRecord
	allocated_amount: number
	advance_amount: number
}

export const BILLING_STATUS_LABELS = {
	unpaid: 'Non payée',
	partially_paid: 'Partiellement payée',
	paid: 'Payée',
	exempted: 'Exonérée',
}
