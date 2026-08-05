export enum UnitType {
    CLINIC = 'clinic',
    MEDICO_TECHNIQUE = 'medico_technique',
    ADMIN = 'admin',
}

export interface Units {
    id: number
    matricule: string
    name: string
    code?: string | null
    type: UnitType | null
    description: string | null
    color?: string | null
    icon?: string | null
    is_active: boolean
    users?: Array<{ id: number; full_name?: string }>
    prestations?: Array<{ id: number; code: string; name: string }>
    created_at?: string
    updated_at?: string
}

export interface UnitDto {
    name: string
    type: UnitType | null
    description: string | ''
    is_active: boolean
    prestation_ids: number[] | []
}

export interface UnitListQuery {
    page?: number
    per_page?: number
    search?: string
}
