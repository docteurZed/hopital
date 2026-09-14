import { api } from '@/services'

export interface ExamParameter {
    id: number
    prestation_id: number
    field_key: string
    label: string
    field_type: 'text' | 'number' | 'boolean' | 'select'
    options: string[]
    unit: string | null
    reference_min: number | null
    reference_max: number | null
    is_required: boolean
    sort_order: number
    ranges?: ExamParameterRange[]
}

export interface ExamParameterRange {
    id?: number
    gender: 'male' | 'female' | 'both'
    min_age_days?: number | null
    max_age_days?: number | null
    reference_min?: number | null
    reference_max?: number | null
    reference_text?: string | null
}

export type ExamParameterPayload = Omit<ExamParameter, 'id'> & { ranges?: ExamParameterRange[] }

export const ExamParametersService = {
    async getAll(prestationId: number): Promise<ExamParameter[]> {
        const response = (await api.get<any>('/admin/exam-parameters', { params: { prestation_id: prestationId } })) as any
        return response.data ?? []
    },

    async create(payload: ExamParameterPayload): Promise<ExamParameter> {
        const response = (await api.post<any>('/admin/exam-parameters', payload)) as any
        return response.data ?? response
    },

    async update(id: number, payload: ExamParameterPayload): Promise<ExamParameter> {
        const response = (await api.put<any>(`/admin/exam-parameters/${id}`, payload)) as any
        return response.data ?? response
    },

    async delete(id: number): Promise<void> {
        await api.delete(`/admin/exam-parameters/${id}`)
    },
}
