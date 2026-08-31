import { ref } from 'vue'
import type { Medications, MedicationDto, MedicationListQuery, PaginationMeta } from '@/types'
import { MedicationsService } from '@/services'

export function useMedications() {
    const medications = ref<Medications[]>([])
    const activeMedications = ref<Medications[]>([])
    const loading = ref(false)
    const error = ref<string | null>(null)
    const validationErrors = ref<Record<string, string[]>>({})
    const meta = ref<PaginationMeta>({
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 0,
    })
    const stats = ref({
        total: 0,
        active: 0,
        inactive: 0,
    })
    const query = ref<MedicationListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchMedications(params: Partial<MedicationListQuery> = {}) {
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
            const response = await MedicationsService.getAll(query.value, controller.signal)
            medications.value = response.data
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

    async function fetchActiveMedications() {
        loading.value = true
        clearErrors()

        try {
            activeMedications.value = await MedicationsService.getActiveMedications()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des assurances actives'
        } finally {
            loading.value = false
        }
    }

    async function createMedication(payload: MedicationDto) {
        clearErrors()

        try {
            const medication = await MedicationsService.create(payload)
            await fetchMedications({ page: 1 })
            return medication
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateMedication(id: number, payload: Partial<MedicationDto>) {
        clearErrors()

        try {
            const updated = await MedicationsService.update(id, payload)
            const idx = medications.value.findIndex((p) => p.id === id)
            if (idx !== -1) medications.value[idx] = updated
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

    async function toggleMedicationStatus(id: number, isActive: boolean) {
        clearErrors()

        try {
            const updated = await MedicationsService.toggleStatus(id, isActive)
            const idx = medications.value.findIndex((p) => p.id === id)
            if (idx !== -1) medications.value[idx] = updated
            return updated
        } catch (e: any) {
            error.value = 'Erreur lors de la mise à jour du statut'
            throw e
        }
    }

    async function deleteMedication(id: number) {
        clearErrors()

        try {
            await MedicationsService.delete(id)
            await fetchMedications({ page: 1 })
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        medications,
        activeMedications,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        fetchMedications,
        fetchActiveMedications,
        createMedication,
        updateMedication,
        deleteMedication,
        toggleMedicationStatus,
    }
}
