export type PeriodEnum = 'postnatal' | 'fetal'
export type ReferenceTypeEnum = 'range' | 'value'
export type GenderEnum = 'male' | 'female' | 'both'
export type GenderFormValue = 'both' | GenderEnum
export type AgeUnit = 'days' | 'weeks' | 'months' | 'years'

export interface ConstanteRange {
    id?: number
    gender: GenderEnum | null
    period: PeriodEnum
    min_age_days: number
    max_age_days: number | null
    reference_type: ReferenceTypeEnum
    reference_min: number | null
    reference_max: number | null
    reference_value: number | null
}

export interface RangeFormItem {
    id?: number
    gender: GenderFormValue
    period: PeriodEnum
    min_age_value: number | null
    min_age_unit: AgeUnit
    max_age_value: number | null
    max_age_unit: AgeUnit
    reference_type: ReferenceTypeEnum
    reference_min: number | null
    reference_max: number | null
    reference_value: number | null
}

export interface Constantes {
    id: number
    code: string
    name: string
    unit: string | null
    description: string | null
    is_active: boolean
    created_at?: string
    updated_at?: string

    ranges?: Array<ConstanteRange>
}

export interface ConstanteDto {
    code: string | ''
    name: string
    unit: string | ''
    description: string | ''
    is_active: boolean

    ranges: Array<ConstanteRange>
}

export interface ConstanteListQuery {
    page?: number
    per_page?: number
    search?: string
}