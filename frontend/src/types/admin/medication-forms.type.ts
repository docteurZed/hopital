export interface MedicationForms {
    id: number
    name: string
    created_at?: string
    updated_at?: string
}

export interface MedicationFormDto {
    name: string
}

export interface MedicationFormListQuery {
    page?: number
    per_page?: number
    search?: string
}
