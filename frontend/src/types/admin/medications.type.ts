import type { MedicationBrands } from "./medication-brands.type"
import type { MedicationDcis } from "./medication-dcis.type"
import type { MedicationForms } from "./medication-forms.type"
import type { MedicationRoutes } from "./medication-routes.type"
import type { Insurances } from "./insurances.type"

export interface Medications {
    id: number
    medication_brand_id: number
    medication_route_id: number
    medication_form_id: number
    medication_dci_id: number
    dose: string
    code: string | null
    is_active: boolean
    created_at?: string
    updated_at?: string

    brand?: MedicationBrands
    route?: MedicationRoutes
    form?: MedicationForms
    dci?: MedicationDcis
    packagings?: MedicationPackaging[]
}

export interface MedicationDto {
    medication_dci_id: number
    medication_form_id: number
    medication_route_id: number
    brand: string
    code: string | null
    dose: string
    is_active?: boolean
    packagings?: MedicationPackagingDto[]
}

export interface MedicationPackagingDto {
    name: string
    type: 'boite' | 'flacon' | 'plaquette' | 'ampoule' | 'sachet' | 'autre'
    quantity: number
    unit?:
        | 'comprime'
        | 'gellule'
        | 'ampoule'
        | 'flacon'
        | 'sachet'
        | 'suppositoire'
        | 'unite'
        | 'ml'
        | 'g'
        | 'mg'
        | 'autre'
    prices?: MedicationPriceDto[]
}

export interface MedicationPackaging extends MedicationPackagingDto {
    id: number
    medication_id: number
    prices?: MedicationPrice[]
}

export interface MedicationPriceDto {
    insurance_id: number | null
    price: number
    pbr: number
    coverage_type: 'percentage' | 'fixed_amount' | null
    coverage_value: number
}

export interface MedicationPrice extends MedicationPriceDto {
    id: number
    medication_id: number
    medication_packaging_id: number
    insurance?: Insurances
}

export interface MedicationListQuery {
    page?: number
    per_page?: number
    search?: string
}
