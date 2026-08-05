import { ref } from 'vue'
import type { Patients, PatientDto, PatientListQuery, PaginationMeta } from '@/types'
import { PatientsService } from '@/services'

export function usePatients() {
    const patients = ref<Patients[]>([])
    const loading = ref(false)
    const searching = ref(false)
    const error = ref<string | null>(null)
    const validationErrors = ref<Record<string, string[]>>({})
    const searchResults = ref<Patients[]>([])
    const meta = ref<PaginationMeta>({
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 0,
    })
    const stats = ref({
        total: 0,
        has_insurance: 0,
        no_insurance: 0,
    })
    const query = ref<PatientListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null
    let searchController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchPatients(params: Partial<PatientListQuery> = {}) {
        query.value = {
            ...query.value,
            ...params,
        }

        activeController?.abort()
        activeController = new AbortController()
        const controller = activeController

        loading.value = true
        clearErrors()

        try {
            const response = await PatientsService.getAll(query.value, controller.signal)
            patients.value = response.data
            meta.value = response.meta
            stats.value = response.extra?.stats ?? stats.value
        } catch (e: any) {
            if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') {
                return
            }
            error.value = 'Erreur lors du chargement'
        } finally {
            if (activeController === controller) {
                loading.value = false
            }
        }
    }

    async function createPatient(payload: PatientDto) {
        clearErrors()

        try {
            const patient = await PatientsService.create(payload)
            await fetchPatients({ page: 1 })
            return patient
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updatePatient(id: number, payload: Partial<PatientDto>) {
        clearErrors()

        try {
            const updated = await PatientsService.update(id, payload)
            const idx = patients.value.findIndex((p) => p.id === id)
            if (idx !== -1) patients.value[idx] = updated
            return updated
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la mise à jour'
            }
            throw e
        }
    }

    async function deletePatient(id: number) {
        clearErrors()

        try {
            await PatientsService.delete(id)
            patients.value = patients.value.filter((p) => p.id !== id)
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    async function searchPatients(q: string) {
        searchController?.abort()
        searchController = new AbortController()
        const controller = searchController

        searching.value = true
        clearErrors()

        try {
            searchResults.value = await PatientsService.search(q, controller.signal)
        } catch (e: any) {
            if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') return
            error.value = 'Erreur lors de la recherche'
            searchResults.value = []
        } finally {
            if (searchController === controller) {
                searching.value = false
            }
        }
    }

    return {
        patients,
        loading,
        searching,
        error,
        validationErrors,
        searchResults,
        meta,
        stats,
        query,
        fetchPatients,
        searchPatients,
        createPatient,
        updatePatient,
        deletePatient,
    }
}
