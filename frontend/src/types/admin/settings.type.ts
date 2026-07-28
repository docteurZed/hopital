export type SettingType = 'string' | 'integer' | 'boolean' | 'json'

export interface Settings {
    id: number
    group: string
    key: string
    value: string | ''
    type: SettingType
    label: string | null
    description: string | null
    is_public: boolean
    created_at?: string
    updated_at?: string
}

export interface SettingUpdateDto {
    value: string | null
}