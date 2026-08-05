import type { UserGender } from './users.type'

export enum MaritalStatus {
    CELIBATAIRE = 'celibataire',
    MARIE = 'marie',
    VEUF = 'veuf',
    DIVORCE = 'divorce',
    AUTRE = 'autre',
}

export interface PatientInsurance {
	id: number
	insurance_name?: string
	reference: string
	is_primary: boolean
	is_active: boolean
	valid_from: string | null
	valid_until: string | null
}

export interface PatientInsurancePayload {
    id: number
    reference: string
    is_primary: boolean
    is_active: boolean
    valid_from: string | null
    valid_until: string | null
}

export interface Patients {
    id: number
    reference: string
    gender: UserGender | null
    first_name: string
    last_name: string
    email: string | null
    phone: string | null
    address: string | null
    birth_date: string | null
    uncertain_birth_date: boolean | null
    estimated_age: number | null
    profession: string | null
    marital_status: MaritalStatus | null
    emergency_contact_name: string | null
    emergency_contact_phone: string | null
    emergency_contact_relationship: string | null
    initials: string
    full_name: string
    insurances: PatientInsurance[]
    created_at?: string
    updated_at?: string
}

export interface PatientDto {
    gender: UserGender | null
    first_name: string
    last_name: string
    email: string | ''
    phone: string | ''
    address: string | '' 
    birth_date: string | null
    uncertain_birth_date: boolean | null
    estimated_age: number | null
    profession: string | ''
    marital_status: MaritalStatus | null
    emergency_contact_name: string | ''
    emergency_contact_phone: string | ''
    emergency_contact_relationship: string | ''
    insurances: PatientInsurancePayload[]
}

export interface PatientListQuery {
    page?: number
    per_page?: number
    search?: string
}

export const MARITAL_STATUS_LABELS: Record<MaritalStatus, string> = {
    [MaritalStatus.CELIBATAIRE]: 'Célibataire',
    [MaritalStatus.MARIE]: 'Marié(e)',
    [MaritalStatus.VEUF]: 'Veuf/Veuve',
    [MaritalStatus.DIVORCE]: 'Divorcé(e)',
    [MaritalStatus.AUTRE]: 'Autre',
}
