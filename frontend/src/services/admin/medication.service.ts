import axios from 'axios'

const API_URL = '/api/v2'

export interface Medication {
    id: number
    name: string
    code?: string
    description?: string
    is_active: boolean
    created_at?: string
    updated_at?: string
}

export interface MedicationStrength {
    id: number
    medication_id: number
    medication_form_id: number
    strength: string
    created_at?: string
    updated_at?: string
}

export interface MedicationPrice {
    id: number
    medication_id: number
    medication_strength_id?: number
    unit_id?: number
    purchase_price: number
    selling_price: number
    insurance_price?: number
    effective_from?: string
    effective_to?: string
    is_active: boolean
    created_at?: string
    updated_at?: string
}

export const medicationService = {
    // Medications
    async getMedications(params?: Record<string, any>) {
        const res = await axios.get(`${API_URL}/medications`, { params })
        return res.data.data
    },

    async getMedication(id: number) {
        const res = await axios.get(`${API_URL}/medications/${id}`)
        return res.data.data
    },

    async createMedication(data: Partial<Medication>) {
        const res = await axios.post(`${API_URL}/medications`, data)
        return res.data.data
    },

    async updateMedication(id: number, data: Partial<Medication>) {
        const res = await axios.put(`${API_URL}/medications/${id}`, data)
        return res.data.data
    },

    async deleteMedication(id: number) {
        await axios.delete(`${API_URL}/medications/${id}`)
    },

    // Strengths
    async getMedicationStrengths(medicationId: number, params?: Record<string, any>) {
        const res = await axios.get(`${API_URL}/medications/${medicationId}/strengths`, { params })
        return res.data.data
    },

    async createMedicationStrength(medicationId: number, data: Partial<MedicationStrength>) {
        const res = await axios.post(`${API_URL}/medications/${medicationId}/strengths`, data)
        return res.data.data
    },

    async updateMedicationStrength(medicationId: number, strengthId: number, data: Partial<MedicationStrength>) {
        const res = await axios.put(`${API_URL}/medications/${medicationId}/strengths/${strengthId}`, data)
        return res.data.data
    },

    // Prices
    async getMedicationPrices(medicationId: number, params?: Record<string, any>) {
        const res = await axios.get(`${API_URL}/medications/${medicationId}/prices`, { params })
        return res.data.data
    },

    async createMedicationPrice(medicationId: number, data: Partial<MedicationPrice>) {
        const res = await axios.post(`${API_URL}/medications/${medicationId}/prices`, data)
        return res.data.data
    },

    async updateMedicationPrice(medicationId: number, priceId: number, data: Partial<MedicationPrice>) {
        const res = await axios.put(`${API_URL}/medications/${medicationId}/prices/${priceId}`, data)
        return res.data.data
    },
}
