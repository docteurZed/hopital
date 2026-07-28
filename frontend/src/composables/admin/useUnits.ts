import { ref } from 'vue'
import type { Units, UnitDto, UnitListQuery, PaginationMeta } from '@/types'
import { UnitsService } from '@/services'

export function useUnits() {
    const units = ref<Units[]>([])
    const activeUnits = ref<Units[]>([])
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
    const query = ref<UnitListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchUnits(params: Partial<UnitListQuery> = {}) {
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
            const response = await UnitsService.getAll(query.value, controller.signal)
            units.value = response.data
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

    async function fetchActiveUnits() {
        loading.value = true
        clearErrors()

        try {
            activeUnits.value = await UnitsService.getActiveUnits()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des unités actives'
        } finally {
            loading.value = false
        }
    }

    async function createUnit(payload: UnitDto) {
        clearErrors()

        try {
            const unit = await UnitsService.create(payload)
            await fetchUnits({ page: 1 })
            return unit
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateUnit(id: number, payload: Partial<UnitDto>) {
        clearErrors()

        try {
            const updated = await UnitsService.update(id, payload)
            const idx = units.value.findIndex((u) => u.id === id)
            if (idx !== -1) units.value[idx] = updated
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

    async function toggleUnitStatus(id: number, isActive: boolean) {
        clearErrors()

        try {
            const updated = await UnitsService.toggleStatus(id, isActive)
            const idx = units.value.findIndex((u) => u.id === id)
            if (idx !== -1) units.value[idx] = updated
            return updated
        } catch (e: any) {
            error.value = 'Erreur lors de la mise à jour du statut'
            throw e
        }
    }

    async function deleteUnit(id: number) {
        clearErrors()

        try {
            await UnitsService.delete(id)
            units.value = units.value.filter((u) => u.id !== id)
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        units,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        activeUnits,
        fetchUnits,
        fetchActiveUnits,
        createUnit,
        updateUnit,
        toggleUnitStatus,
        deleteUnit,
    }
}
