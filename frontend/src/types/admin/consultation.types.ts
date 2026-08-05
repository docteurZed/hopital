export interface Consultation {
    id: number
    order_item_id: number
    doctor_id: number
    chief_complaint?: string
    history?: string
    physical_exam?: string
    diagnosis?: string
    treatment_plan?: string
    created_at?: string
    updated_at?: string
    doctor?: {
        id: number
        name: string
    }
    constantes?: ConsultationConstante[]
    medical_infos?: ConsultationMedicalInfo[]
}

export interface ConsultationConstante {
    id: number
    consultation_id: number
    constante_id: number
    value: string | number
    unit?: string
    normality_status: 'normal' | 'high' | 'low'
    comment?: string
    created_at?: string
    updated_at?: string
}

export interface ConsultationMedicalInfo {
    id: number
    consultation_id: number
    medical_info_id: number
    value: any[]
    created_at?: string
    updated_at?: string
}
