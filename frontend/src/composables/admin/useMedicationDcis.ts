import { ref } from 'vue'
import type {
    MedicationDcis,
    MedicationDciDto,
    MedicationDciListQuery,
    PaginationMeta,
} from '@/types'
import { MedicationDcisService } from '@/services'

export function useMedicationDcis() {
    const medicationDcis = ref<MedicationDcis[]>([])
    const totalMedicationDcis = ref<MedicationDcis[]>([])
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
    })
    const query = ref<MedicationDciListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchMedicationDcis(params: Partial<MedicationDciListQuery> = {}) {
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
            const response = await MedicationDcisService.getAll(query.value, controller.signal)
            medicationDcis.value = response.data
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

    async function fetchTotalMedicationDcis() {
        loading.value = true
        clearErrors()

        try {
            totalMedicationDcis.value = await MedicationDcisService.getTotalDcis()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des catégories de médicaments'
        } finally {
            loading.value = false
        }
    }

    async function createMedicationDci(payload: MedicationDciDto) {
        clearErrors()

        try {
            const dci = await MedicationDcisService.create(payload)
            await fetchMedicationDcis({ page: 1 })
            return dci
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateMedicationDci(id: number, payload: Partial<MedicationDciDto>) {
        clearErrors()

        try {
            const updated = await MedicationDcisService.update(id, payload)
            const idx = medicationDcis.value.findIndex((p) => p.id === id)
            if (idx !== -1) medicationDcis.value[idx] = updated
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

    async function deleteMedicationDci(id: number) {
        clearErrors()

        try {
            await MedicationDcisService.delete(id)
            await fetchMedicationDcis({ page: 1 })
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        medicationDcis,
        totalMedicationDcis,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        fetchMedicationDcis,
        fetchTotalMedicationDcis,
        createMedicationDci,
        updateMedicationDci,
        deleteMedicationDci,
    }
}
