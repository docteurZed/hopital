export interface MedicalInfos {
    id: number
    code: string
    label: string
    type: 'text' | 'long_text' | 'number' | 'boolean' | 'date' | 'select' | 'multi_select'
    options: string[] | []
    group: string | ''
    is_active: boolean
    created_at?: string
    updated_at?: string
}

export interface MedicalInfosDto {
    code: string | ''
    label: string
    type: 'text' | 'long_text' | 'number' | 'boolean' | 'date' | 'select' | 'multi_select'
    options: string[] | []
    group: string | ''
    is_active: boolean
}

export interface MedicalInfosListQuery {
    page?: number
    per_page?: number
    search?: string
}
