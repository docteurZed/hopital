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
    care_profile?: CareProfile | null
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
    care_profile?: CareProfile | null
}

export interface CareProfile {
    category?: string
    default_duration_days?: number
    default_frequency?: string
    default_schedule_times?: string[]
    default_instructions?: string
}

export interface PrestationListQuery {
    page?: number
    per_page?: number
    search?: string
}
