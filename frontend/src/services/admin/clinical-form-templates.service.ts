import { api } from '@/services'

export type ClinicalFieldType = 'text' | 'long_text' | 'integer' | 'decimal' | 'date' | 'time' | 'boolean' | 'single_choice' | 'multiple_choice'

export interface ClinicalFormFieldInput {
    field_key: string
    label: string
    field_type: ClinicalFieldType
    unit?: string | null
    options?: string[]
    is_required?: boolean
    sort_order?: number
}

export interface ClinicalFormTemplateInput {
    module_type: 'consultation' | 'care'
    unit_id?: number | null
    prestation_unit_id?: number | null
    name: string
    description?: string | null
    sections: Array<{
        label: string
        description?: string | null
        sort_order?: number
        fields: ClinicalFormFieldInput[]
    }>
}

export interface ClinicalFormTemplateRecord extends ClinicalFormTemplateInput {
    id: number
        prestation_unit_id?: number | null
    status: 'draft' | 'published' | 'retired'
    published_at?: string | null
    created_at?: string
}

function unwrap<T>(response: any): T {
    return (response?.data ?? response) as T
}

export const ClinicalFormTemplatesService = {
    async getAll(filters: { unit_id?: number; module_type?: 'consultation' | 'care' } = {}) {
        const response = await api.get<any>('/admin/clinical-form-templates', { params: filters })
        return unwrap<ClinicalFormTemplateRecord[]>(response)
    },

    async create(payload: ClinicalFormTemplateInput) {
        return unwrap<ClinicalFormTemplateRecord>(await api.post<any>('/admin/clinical-form-templates', payload))
    },

    async getById(id: number) {
        return unwrap<ClinicalFormTemplateRecord>(await api.get<any>(`/admin/clinical-form-templates/${id}`))
    },

    async update(id: number, payload: ClinicalFormTemplateInput) {
        return unwrap<ClinicalFormTemplateRecord>(await api.put<any>(`/admin/clinical-form-templates/${id}`, payload))
    },

    async publish(id: number) {
        return unwrap<ClinicalFormTemplateRecord>(await api.post<any>(`/admin/clinical-form-templates/${id}/publish`))
    },
}
