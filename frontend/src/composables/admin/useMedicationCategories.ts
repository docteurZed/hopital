import { ref } from 'vue'
import type {
    MedicationCategories,
    MedicationCategoryDto,
    MedicationCategoryListQuery,
    PaginationMeta,
} from '@/types'
import { MedicationCategoriesService } from '@/services'

export function useMedicationCategories() {
    const medicationCategories = ref<MedicationCategories[]>([])
    const totalMedicationCategories = ref<MedicationCategories[]>([])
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
    const query = ref<MedicationCategoryListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchMedicationCategories(params: Partial<MedicationCategoryListQuery> = {}) {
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
            const response = await MedicationCategoriesService.getAll(
                query.value,
                controller.signal,
            )
            medicationCategories.value = response.data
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

    async function fetchTotalMedicationCategories() {
        loading.value = true
        clearErrors()

        try {
            totalMedicationCategories.value = await MedicationCategoriesService.getTotalCategories()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des catégories de médicaments'
        } finally {
            loading.value = false
        }
    }

    async function createMedicationCategory(payload: MedicationCategoryDto) {
        clearErrors()

        try {
            const category = await MedicationCategoriesService.create(payload)
            await fetchMedicationCategories({ page: 1 })
            return category
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateMedicationCategory(id: number, payload: Partial<MedicationCategoryDto>) {
        clearErrors()

        try {
            const updated = await MedicationCategoriesService.update(id, payload)
            const idx = medicationCategories.value.findIndex((p) => p.id === id)
            if (idx !== -1) medicationCategories.value[idx] = updated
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

    async function deleteMedicationCategory(id: number) {
        clearErrors()

        try {
            await MedicationCategoriesService.delete(id)
            await fetchMedicationCategories({ page: 1 })
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        medicationCategories,
        totalMedicationCategories,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        fetchMedicationCategories,
        fetchTotalMedicationCategories,
        createMedicationCategory,
        updateMedicationCategory,
        deleteMedicationCategory,
    }
}
