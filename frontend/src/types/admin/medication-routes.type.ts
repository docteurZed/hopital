export interface MedicationRoutes {
    id: number
    name: string
    created_at?: string
    updated_at?: string
}

export interface MedicationRouteDto {
    name: string
}

export interface MedicationRouteListQuery {
    page?: number
    per_page?: number
    search?: string
}
