export interface ConsumableRecord {
	id: number
	code: string
	name: string
	category: string | null
	unit: string | null
	is_active: boolean
	total_quantity_on_hand: number
	stocks?: ConsumableStockRecord[]
	created_at?: string
	updated_at?: string
}

export interface ConsumableDto {
	code?: string | null
	name: string
	category?: string
	unit?: string
	is_active?: boolean
	stocks?: ConsumableStockDto[]
}

export interface ConsumableStockDto {
	unit_id?: number | null
	batch_number?: string
	expiry_date?: string
	quantity_on_hand: number
	unit_cost: number
	unit_price: number
	received_at?: string
	notes?: string
}

export interface ConsumableStockRecord {
	id: number
	consumable_id: number
	unit_id: number | null
	batch_number: string | null
	expiry_date: string | null
	quantity_on_hand: number
	unit_cost: number
	unit_price: number
	received_at: string | null
	notes: string | null
	consumable?: { id: number; name: string; code: string; unit?: string | null } | null
	unit?: { id: number; name: string } | null
}

export interface ConsumableIssuanceRecord {
	id: number
	visit_id: number
	issued_by: number | null
	issued_at: string | null
	notes: string | null
	visit?: { id: number; patient?: { id: number; full_name?: string | null } | null } | null
	issuer?: { id: number; full_name?: string | null } | null
	items?: Array<{ id: number; consumable_stock_id: number; quantity: number; unit_price: number; stock?: ConsumableStockRecord | null }>
}
