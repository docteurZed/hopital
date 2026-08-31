import { ref } from 'vue'
import type {
    PrestationUnits,
    PrestationUnitValidityDto,
    PrestationUnitPriceDto,
    PaginationMeta,
    PrestationUnitListQuery,
} from '@/types'
import { PrestationUnitsService } from '@/services'

export function usePrestationUnits() {
    const prestationUnits = ref<PrestationUnits[]>([])
    const loading = ref(false)
    const error = ref<string | null>(null)
    const validationErrors = ref<Record<string, string[]>>({})
    const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
    const stats = ref({ total: 0, without_price: 0 })
    const query = ref<PrestationUnitListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchPrestationUnits(params: Partial<PrestationUnitListQuery> = {}) {
        query.value = { ...query.value, ...params }

        activeController?.abort()
        activeController = new AbortController()
        const controller = activeController

        loading.value = true
        clearErrors()

        try {
            const response = await PrestationUnitsService.getAll(query.value, controller.signal)
            prestationUnits.value = response.data
            meta.value = response.meta
            stats.value = response.extra?.stats ?? stats.value
        } catch (e: any) {
            if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') return
            error.value = 'Erreur lors du chargement'
        } finally {
            if (activeController === controller) loading.value = false
        }
    }

    async function updateValidity(id: number, payload: PrestationUnitValidityDto) {
        clearErrors()

        try {
            const updated = await PrestationUnitsService.updateValidity(id, payload)
            const idx = prestationUnits.value.findIndex((p) => p.id === id)
            if (idx !== -1) prestationUnits.value[idx] = updated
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

    async function addPrice(prestationUnitId: number, payload: PrestationUnitPriceDto) {
        clearErrors()

        try {
            return await PrestationUnitsService.addPrice(prestationUnitId, payload)
        } catch (e: any) {
            if (e?.status === 422) validationErrors.value = e.errors
            else error.value = "Erreur lors de l'ajout du tarif"
            throw e
        }
    }

    async function updatePrice(
        prestationUnitId: number,
        priceId: number,
        payload: PrestationUnitPriceDto,
    ) {
        clearErrors()

        try {
            return await PrestationUnitsService.updatePrice(prestationUnitId, priceId, payload)
        } catch (e: any) {
            if (e?.status === 422) validationErrors.value = e.errors
            else error.value = 'Erreur lors de la mise à jour du tarif'
            throw e
        }
    }

    async function deletePrice(prestationUnitId: number, priceId: number) {
        clearErrors()

        try {
            await PrestationUnitsService.deletePrice(prestationUnitId, priceId)
            await fetchPrestationUnits({ page: 1 })
        } catch {
            error.value = 'Erreur lors de la suppression du tarif'
            throw new Error('delete_price_failed')
        }
    }

    return {
        prestationUnits,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        fetchPrestationUnits,
        updateValidity,
        addPrice,
        updatePrice,
        deletePrice,
    }
}
