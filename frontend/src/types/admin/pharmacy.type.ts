export interface PrescriptionRecord {
	id: number
	visit_id: number
	order_id: number | null
	prescribed_by: number | null
	prescribed_at: string | null
	notes: string | null
	visit?: { id: number; patient?: { id: number; full_name?: string | null } | null } | null
	prescriber?: { id: number; full_name?: string | null } | null
	items?: Array<{
		id: number
		medication_id: number | null
		medication_name: string | null
		quantity: number
		dosage: string | null
		frequency: string | null
		duration: string | null
		instructions: string | null
		medication?: { id: number; code: string; dose?: string | null; brand?: { name: string } | null; dci?: { name: string } | null; form?: { name: string } | null; route?: { name: string } | null } | null
		order_item?: { id: number; billing_status: 'unpaid' | 'partially_paid' | 'paid' | 'exempted' | null; billing_items?: Array<{ id: number; status: 'unpaid' | 'partially_paid' | 'paid' | 'exempted' }> } | null
	}>
	dispensations?: DispensationRecord[]
}

export interface DispensationRecord {
	id: number
	prescription_id: number | null
	visit_id: number
	dispensed_by: number | null
	dispensed_at: string | null
	notes: string | null
	prescription?: PrescriptionRecord | null
	visit?: { id: number; patient?: { id: number; full_name?: string | null } | null } | null
	dispenser?: { id: number; full_name?: string | null } | null
	items?: Array<{
		id: number
		prescription_item_id: number | null
		pharmacy_stock_id: number | null
		quantity_dispensed: number
		pharmacy_stock?: PharmacyStockRecord | null
	}>
}

export interface PharmacyStockRecord {
	id: number
	medication_id: number
	unit_id: number | null
	batch_number: string | null
	expiry_date: string | null
	quantity_on_hand: number
	unit_cost: number
	unit_price: number
	received_at: string | null
	notes: string | null
	medication?: { id: number; code: string; dose?: string | null; brand?: { name: string } | null; dci?: { name: string } | null } | null
	unit?: { id: number; name: string } | null
}
