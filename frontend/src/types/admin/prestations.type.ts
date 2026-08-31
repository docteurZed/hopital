import type { UnitType } from "./units.type"

export enum PrestationType {
    CONSULTATION = 'consultation',
    LABORATOIRE = 'laboratoire',
    IMAGERIE = 'imagerie',
    SOIN = 'soin',
    HOSPITALISATION = 'hospitalisation',
    CHIRURGIE = 'chirurgie',
    AUTRE = 'autre'
}

export interface Prestations {
    id: number
    code: string
    name: string
    type: PrestationType | null
    module_type?: string | null
    description: string | ''
    units?: Array<{ id: number; code: string; name: string; type: UnitType | null }>
    is_active: boolean
    has_price: boolean
    created_at?: string
    updated_at?: string
}

export interface PrestationDto {
    code: string | ''
    name: string
    type: PrestationType | null
    description: string | ''
    is_active: boolean
    unit_ids: number[]
}

export interface PrestationListQuery {
    page?: number
    per_page?: number
    search?: string
}
