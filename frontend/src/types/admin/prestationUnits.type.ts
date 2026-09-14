import type { UnitType } from './units.type'

export type PriceContext = 'unique' | 'day' | 'night' | 'weekend' | 'holiday'
export type CoverageType = 'percentage' | 'fixed_amount' | null

export interface InsuranceOption {
	id: number
	code: string
	name: string
}

export interface PrestationUnitPrice {
	id: number
	prestation_unit_id: number
	insurance_id: number | null
	insurance?: InsuranceOption | null
	context: PriceContext
	price: number
	pbr: number | null
	coverage_type: CoverageType
	coverage_value: number | null
	created_at?: string
	updated_at?: string
}

export interface PrestationUnits {
	id: number
	unit?: { id: number; code: string; name: string; type: UnitType | null } | null
	prestation?: { id: number; code: string; name: string; type?: string | null; module_type?: string | null } | null
	validity: number
	prices?: PrestationUnitPrice[]
	created_at?: string
	updated_at?: string
}

export interface PrestationUnitValidityDto {
	validity: number | null
}

export interface PrestationUnitPriceDto {
	insurance_id: number | null
	context: PriceContext
	price: number
	pbr: number | null
	coverage_type: CoverageType
	coverage_value: number | null
}

export interface PrestationUnitListQuery {
	page?: number
	per_page?: number
	search?: string
    unit_id?: number | null
	module_type?: string
    without_price?: boolean
    priced_only?: boolean
}

export const PRICE_CONTEXT_LABELS: Record<PriceContext, string> = {
	unique: 'Unique',
	day: 'Jour',
	night: 'Nuit',
	weekend: 'Weekend',
	holiday: 'Jour férié',
}

export const COVERAGE_TYPE_LABELS: Record<'percentage' | 'fixed_amount', string> = {
	percentage: 'Pourcentage',
	fixed_amount: 'Montant fixe',
}