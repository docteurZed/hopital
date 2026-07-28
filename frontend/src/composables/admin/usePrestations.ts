import { ref } from 'vue'
import type { Prestations, PrestationDto, PrestationListQuery, PaginationMeta } from '@/types'
import { PrestationsService } from '@/services'

export function usePrestations() {
    const prestations = ref<Prestations[]>([])
    const activePrestations = ref<Prestations[]>([])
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
    const query = ref<PrestationListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchPrestations(params: Partial<PrestationListQuery> = {}) {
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
            const response = await PrestationsService.getAll(query.value, controller.signal)
            prestations.value = response.data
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

    async function fetchActivePrestations() {
        loading.value = true
        clearErrors()

        try {
            activePrestations.value = await PrestationsService.getActivePrestations()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des prestations actives'
        } finally {
            loading.value = false
        }
    }

    async function createPrestation(payload: PrestationDto) {
        clearErrors()

        try {
            const prestation = await PrestationsService.create(payload)
            await fetchPrestations({ page: 1 })
            return prestation
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updatePrestation(id: number, payload: Partial<PrestationDto>) {
        clearErrors()

        try {
            const updated = await PrestationsService.update(id, payload)
            const idx = prestations.value.findIndex((p) => p.id === id)
            if (idx !== -1) prestations.value[idx] = updated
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

    async function togglePrestationStatus(id: number, isActive: boolean) {
        clearErrors()

        try {
            const updated = await PrestationsService.toggleStatus(id, isActive)
            const idx = prestations.value.findIndex((p) => p.id === id)
            if (idx !== -1) prestations.value[idx] = updated
            return updated
        } catch (e: any) {
            error.value = 'Erreur lors de la mise à jour du statut'
            throw e
        }
    }

    async function deletePrestation(id: number) {
        clearErrors()

        try {
            await PrestationsService.delete(id)
            prestations.value = prestations.value.filter((p) => p.id !== id)
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        prestations,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        activePrestations,
        fetchPrestations,
        fetchActivePrestations,
        createPrestation,
        updatePrestation,
        togglePrestationStatus,
        deletePrestation,
    }
}
