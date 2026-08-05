import { ref } from 'vue'
import type { Constantes, ConstanteDto, ConstanteListQuery, PaginationMeta } from '@/types'
import { ConstantesService } from '@/services'

export function useConstantes() {
    const constantes = ref<Constantes[]>([])
    const activeConstantes = ref<Constantes[]>([])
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
    const query = ref<ConstanteListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchConstantes(params: Partial<ConstanteListQuery> = {}) {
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
            const response = await ConstantesService.getAll(query.value, controller.signal)
            constantes.value = response.data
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

    async function fetchActiveConstantes() {
        loading.value = true
        clearErrors()

        try {
            activeConstantes.value = await ConstantesService.getActiveConstantes()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des constantes actives'
        } finally {
            loading.value = false
        }
    }

    async function createConstante(payload: ConstanteDto) {
        clearErrors()

        try {
            const constante = await ConstantesService.create(payload)
            await fetchConstantes({ page: 1 })
            return constante
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateConstante(id: number, payload: Partial<ConstanteDto>) {
        clearErrors()

        try {
            const updated = await ConstantesService.update(id, payload)
            const idx = constantes.value.findIndex((p) => p.id === id)
            if (idx !== -1) constantes.value[idx] = updated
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

    async function toggleConstanteStatus(id: number, isActive: boolean) {
        clearErrors()

        try {
            const updated = await ConstantesService.toggleStatus(id, isActive)
            const idx = constantes.value.findIndex((p) => p.id === id)
            if (idx !== -1) constantes.value[idx] = updated
            return updated
        } catch (e: any) {
            error.value = 'Erreur lors de la mise à jour du statut'
            throw e
        }
    }

    async function deleteConstante(id: number) {
        clearErrors()

        try {
            await ConstantesService.delete(id)
            constantes.value = constantes.value.filter((p) => p.id !== id)
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        constantes,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        activeConstantes,
        fetchConstantes,
        fetchActiveConstantes,
        createConstante,
        updateConstante,
        toggleConstanteStatus,
        deleteConstante,
    }
}
