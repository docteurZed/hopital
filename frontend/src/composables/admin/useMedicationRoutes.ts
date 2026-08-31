import { ref } from 'vue'
import type {
    MedicationRoutes,
    MedicationRouteDto,
    MedicationRouteListQuery,
    PaginationMeta,
} from '@/types'
import { MedicationRoutesService } from '@/services'

export function useMedicationRoutes() {
    const medicationRoutes = ref<MedicationRoutes[]>([])
    const totalMedicationRoutes = ref<MedicationRoutes[]>([])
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
    const query = ref<MedicationRouteListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchMedicationRoutes(params: Partial<MedicationRouteListQuery> = {}) {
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
            const response = await MedicationRoutesService.getAll(query.value, controller.signal)
            medicationRoutes.value = response.data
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

    async function fetchTotalMedicationRoutes() {
        loading.value = true
        clearErrors()

        try {
            totalMedicationRoutes.value = await MedicationRoutesService.getTotalRoutes()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des catégories de médicaments'
        } finally {
            loading.value = false
        }
    }

    async function createMedicationRoute(payload: MedicationRouteDto) {
        clearErrors()

        try {
            const route = await MedicationRoutesService.create(payload)
            await fetchMedicationRoutes({ page: 1 })
            return route
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateMedicationRoute(id: number, payload: Partial<MedicationRouteDto>) {
        clearErrors()

        try {
            const updated = await MedicationRoutesService.update(id, payload)
            const idx = medicationRoutes.value.findIndex((p) => p.id === id)
            if (idx !== -1) medicationRoutes.value[idx] = updated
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

    async function deleteMedicationRoute(id: number) {
        clearErrors()

        try {
            await MedicationRoutesService.delete(id)
            await fetchMedicationRoutes({ page: 1 })
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        medicationRoutes,
        totalMedicationRoutes,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        fetchMedicationRoutes,
        fetchTotalMedicationRoutes,
        createMedicationRoute,
        updateMedicationRoute,
        deleteMedicationRoute,
    }
}
