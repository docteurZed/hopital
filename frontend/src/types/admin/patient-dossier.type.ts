export interface PatientMedicalInfoValue {
	id: number
	patient_id: number
	medical_info_id: number
	value: any
	comment: string | null
	recorded_at: string | null
	medical_info?: {
		id: number
		code: string
		label: string
		type: 'text' | 'long_text' | 'number' | 'boolean' | 'date' | 'select' | 'multi_select'
		options: string[] | null
		group: string | null
	}
	recorded_by?: { id: number; full_name?: string | null } | null
}

export interface PatientDossierSummary {
	visits_count: number
	consultations_count: number
	prescriptions_count: number
	laboratory_results_count: number
}
