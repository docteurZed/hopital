import { api, uploadApi } from '@/services'

export interface MedicalDocumentRecord { id: number; patient_id: number; encounter_id: number | null; document_type: string; title: string; original_name: string; mime_type: string; size: number; created_at: string; uploader?: { full_name?: string | null } | null }

export const MedicalDocumentsService = {
    async getAll(patientId: number) {
        const response = (await api.get<any>(`/admin/patients/${patientId}/medical-documents`)) as any
        return (response?.data ?? response ?? []) as MedicalDocumentRecord[]
    },
    async upload(patientId: number, payload: { file: File; document_type: string; title?: string; encounter_id?: number | null }) {
        const body = new FormData()
        body.append('file', payload.file)
        body.append('document_type', payload.document_type)
        if (payload.title) body.append('title', payload.title)
        if (payload.encounter_id) body.append('encounter_id', String(payload.encounter_id))
        const response = (await uploadApi.post<any>(`/admin/patients/${patientId}/medical-documents`, body)) as any
        return (response?.data ?? response) as MedicalDocumentRecord
    },
    async download(documentRecord: MedicalDocumentRecord) {
        const response = await uploadApi.get(`/admin/medical-documents/${documentRecord.id}/download`, { responseType: 'blob' })
            const url = URL.createObjectURL(response as unknown as Blob)
            const link = document.createElement('a')
            link.href = url
        link.download = documentRecord.original_name
        link.click()
        URL.revokeObjectURL(url)
    },
}
