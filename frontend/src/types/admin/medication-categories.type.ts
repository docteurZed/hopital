export interface MedicationCategories {
    id: number
    parent_id?: number
    name: string
    created_at?: string
    updated_at?: string

    parent?: MedicationCategories
    children?: MedicationCategories[]
}

export interface MedicationCategoryDto {
    parent_id?: number
    name: string
}

export interface MedicationCategoryListQuery {
    page?: number
    per_page?: number
    search?: string
}
