import { ref } from 'vue'
import type { MedicalInfos, MedicalInfosDto, MedicalInfosListQuery, PaginationMeta } from '@/types'
import { MedicalInfosService } from '@/services'

export function useMedicalInfos() {
    const medicalInfos = ref<MedicalInfos[]>([])
    const activeMedicalInfos = ref<MedicalInfos[]>([])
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
    const query = ref<MedicalInfosListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchMedicalInfos(params: Partial<MedicalInfosListQuery> = {}) {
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
            const response = await MedicalInfosService.getAll(query.value, controller.signal)
            medicalInfos.value = response.data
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

    async function fetchActiveMedicalInfos() {
        loading.value = true
        clearErrors()

        try {
            activeMedicalInfos.value = await MedicalInfosService.getActiveMedicalInfos()
        } catch (e: any) {
            error.value = 'Erreur lors du chargement des informations médicales actives'
        } finally {
            loading.value = false
        }
    }

    async function createMedicalInfo(payload: MedicalInfosDto) {
        clearErrors()

        try {
            const medicalInfo = await MedicalInfosService.create(payload)
            await fetchMedicalInfos({ page: 1 })
            return medicalInfo
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateMedicalInfo(id: number, payload: Partial<MedicalInfosDto>) {
        clearErrors()

        try {
            const updated = await MedicalInfosService.update(id, payload)
            const idx = medicalInfos.value.findIndex((p) => p.id === id)
            if (idx !== -1) medicalInfos.value[idx] = updated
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

    async function toggleMedicalInfoStatus(id: number, isActive: boolean) {
        clearErrors()

        try {
            const updated = await MedicalInfosService.toggleStatus(id, isActive)
            const idx = medicalInfos.value.findIndex((p) => p.id === id)
            if (idx !== -1) medicalInfos.value[idx] = updated
            return updated
        } catch (e: any) {
            error.value = 'Erreur lors de la mise à jour du statut'
            throw e
        }
    }

    async function deleteMedicalInfo(id: number) {
        clearErrors()

        try {
            await MedicalInfosService.delete(id)
            medicalInfos.value = medicalInfos.value.filter((p) => p.id !== id)
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        medicalInfos,
        activeMedicalInfos,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        fetchMedicalInfos,
        fetchActiveMedicalInfos,
        createMedicalInfo,
        updateMedicalInfo,
        deleteMedicalInfo,
        toggleMedicalInfoStatus,
    }
}
