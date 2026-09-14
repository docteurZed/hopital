export interface ClinicalEncounter {
    id: number
    patient_id: number
    episode_of_care_id: number
    visit_id: number | null
    type: 'initial' | 'follow_up' | 'referral' | 'emergency'
    status: 'scheduled' | 'in_progress' | 'completed' | 'cancelled'
    started_at: string | null
    ended_at: string | null
    notes: string | null
    created_at: string
    consultation?: { id: number; order_item_id?: number; diagnosis?: string | null } | null
    visit?: { id: number; reference: string } | null
}

export interface ClinicalEpisode {
    id: number
    patient_id: number
    status: 'open' | 'closed' | 'suspended'
    reason: string | null
    notes: string | null
    opened_at: string | null
    closed_at: string | null
    encounters: ClinicalEncounter[]
}