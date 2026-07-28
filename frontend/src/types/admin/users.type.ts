import type { UnitType } from './units.type'

export enum Role {
    SUPER_ADMINISTRATEUR = 'super_administrateur',

    MEDECIN = 'medecin',
    INFIRMIER = 'infirmier',
    SAGE_FEMME = 'sage_femme',
    LABORANTIN = 'laborantin',
    TECHNICIEN_RADIO = 'technicien_radio',
    PHARMACIEN = 'pharmacien',

    CAISSIER = 'caissier',
    COMPTABLE = 'comptable',
    SECRETAIRE = 'secretaire',
    ADMINISTRATEUR = 'administrateur',
    DIRECTION = 'direction',
    INFORMATICIEN = 'informaticien',
    TECHNICIEN = 'technicien',

    STAGIAIRE = 'stagiaire',
    OBSERVATEUR = 'observateur',
}

export enum UserGender {
    MALE = 'male',
    FEMALE = 'female',
}

export enum UserTitle {
    DR = 'dr',
    PR = 'pr',
    MR = 'mr',
    MME = 'mme',
    MLLE = 'mlle',
}

export enum UserResponsibility {
    HEAD = 'head',
    DEPUTY_HEAD = 'deputy_head',
    SUPERVISOR = 'supervisor',
    COORDINATOR = 'coordinator',
    MEMBER = 'member',
    INTERN = 'intern',
    RESIDENT = 'resident',
    OBSERVER = 'observer',
}

export interface UserUnitDto {
    unit_id: number
    responsibility: UserResponsibility
    is_primary: boolean
}

export interface UserFormDto {
    title: UserTitle | ''
    first_name: string
    last_name: string
    email: string
    phone: string
    gender: UserGender | ''
    birth_date: string
    address: string
    specialty: string
    role: Role | ''
    is_active: boolean
    units: UserUnitDto[]
}

export interface Users {
    [key: string]: any
}

export interface UserDto {
    name?: string
    first_name?: string
    last_name?: string
    email: string
    phone: string
    role?: Role
    is_active?: boolean
    title?: UserTitle | null
    gender?: UserGender | null
    birth_date?: string | null
    address?: string | null
    specialty?: string | null
    profile_photo?: string | null
    permissions?: string[]
    units?: UserUnitDto[]
}

export interface RoleWithPermissions {
    id: number
    name: string
    permissions: string[]
}

export type UnitTypeKey = UnitType.CLINIC | UnitType.MEDICO_TECHNIQUE | UnitType.ADMIN
export type RoleGroupKey = UnitTypeKey

export interface UserListQuery {
    page?: number
    per_page?: number
    search?: string
    role_group?: RoleGroupKey | null
}

export interface UserListStats {
    total: number
    active: number
    inactive: number
    clinical: number
}

export interface UserRoleCounts {
    clinical: number
    admin: number
    tech: number
}

export interface PasswordDto {
    current_password: string
    password: string
    password_confirmation: string
}
