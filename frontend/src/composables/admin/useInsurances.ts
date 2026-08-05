import { ref } from 'vue'
import type { Insurances, InsuranceDto, InsuranceListQuery, PaginationMeta } from '@/types'
import { InsurancesService } from '@/services'

export function useInsurances() {
    const insurances = ref<Insurances[]>([])
    const activeInsurances = ref<Insurances[]>([])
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
    const query = ref<InsuranceListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchInsurances(params: Partial<InsuranceListQuery> = {}) {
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
            const response = await InsurancesService.getAll(query.value, controller.signal)
            insurances.value = response.data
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

    async function fetchActiveInsurances() {
        loading.value = true
        clearErrors()

        try {
            activeInsurances.value = await InsurancesService.getActiveInsurances()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des assurances actives'
        } finally {
            loading.value = false
        }
    }

    async function createInsurance(payload: InsuranceDto) {
        clearErrors()

        try {
            const insurance = await InsurancesService.create(payload)
            await fetchInsurances({ page: 1 })
            return insurance
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateInsurance(id: number, payload: Partial<InsuranceDto>) {
        clearErrors()

        try {
            const updated = await InsurancesService.update(id, payload)
            const idx = insurances.value.findIndex((p) => p.id === id)
            if (idx !== -1) insurances.value[idx] = updated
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

    async function toggleInsuranceStatus(id: number, isActive: boolean) {
        clearErrors()

        try {
            const updated = await InsurancesService.toggleStatus(id, isActive)
            const idx = insurances.value.findIndex((p) => p.id === id)
            if (idx !== -1) insurances.value[idx] = updated
            return updated
        } catch (e: any) {
            error.value = 'Erreur lors de la mise à jour du statut'
            throw e
        }
    }

    async function deleteInsurance(id: number) {
        clearErrors()

        try {
            await InsurancesService.delete(id)
            insurances.value = insurances.value.filter((p) => p.id !== id)
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        insurances,
        activeInsurances,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        fetchInsurances,
        fetchActiveInsurances,
        createInsurance,
        updateInsurance,
        deleteInsurance,
        toggleInsuranceStatus,
    }
}
