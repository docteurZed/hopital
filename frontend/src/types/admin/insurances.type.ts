export interface Insurances {
    id: number
    code: string
    name: string
    phone: string
    address: string | null
    is_active: boolean
    created_at?: string
    updated_at?: string
}

export interface InsuranceDto {
    code: string | ''
    name: string
    phone: string
    address: string | ''
    is_active: boolean
}

export interface InsuranceListQuery {
    page?: number
    per_page?: number
    search?: string
}
