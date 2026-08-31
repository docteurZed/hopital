import type { MedicationCategories } from "./medication-categories.type"

export interface MedicationDcis {
    id: number
    medication_category_id: number
    name: string
    created_at?: string
    updated_at?: string

    category?: MedicationCategories
}

export interface MedicationDciDto {
    medication_category_id: number
    name: string
}

export interface MedicationDciListQuery {
    page?: number
    per_page?: number
    search?: string
}
