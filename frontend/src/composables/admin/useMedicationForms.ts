import { ref } from 'vue'
import type {
    MedicationForms,
    MedicationFormDto,
    MedicationFormListQuery,
    PaginationMeta,
} from '@/types'
import { MedicationFormsService } from '@/services'

export function useMedicationForms() {
    const medicationForms = ref<MedicationForms[]>([])
    const totalMedicationForms = ref<MedicationForms[]>([])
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
    const query = ref<MedicationFormListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchMedicationForms(params: Partial<MedicationFormListQuery> = {}) {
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
            const response = await MedicationFormsService.getAll(query.value, controller.signal)
            medicationForms.value = response.data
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

    async function fetchTotalMedicationForms() {
        loading.value = true
        clearErrors()

        try {
            totalMedicationForms.value = await MedicationFormsService.getTotalForms()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des catégories de médicaments'
        } finally {
            loading.value = false
        }
    }

    async function createMedicationForm(payload: MedicationFormDto) {
        clearErrors()

        try {
            const form = await MedicationFormsService.create(payload)
            await fetchMedicationForms({ page: 1 })
            return form
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateMedicationForm(id: number, payload: Partial<MedicationFormDto>) {
        clearErrors()

        try {
            const updated = await MedicationFormsService.update(id, payload)
            const idx = medicationForms.value.findIndex((p) => p.id === id)
            if (idx !== -1) medicationForms.value[idx] = updated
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

    async function deleteMedicationForm(id: number) {
        clearErrors()

        try {
            await MedicationFormsService.delete(id)
            await fetchMedicationForms({ page: 1 })
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        medicationForms,
        totalMedicationForms,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        fetchMedicationForms,
        fetchTotalMedicationForms,
        createMedicationForm,
        updateMedicationForm,
        deleteMedicationForm,
    }
}
