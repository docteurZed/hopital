import { ref } from 'vue'
import type { Holidays, HolidayDto, HolidayListQuery, PaginationMeta } from '@/types'
import { HolidaysService } from '@/services'

export function useHolidays() {
    const holidays = ref<Holidays[]>([])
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
    const query = ref<HolidayListQuery>({
        page: 1,
        per_page: 10,
        search: '',
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchHolidays(params: Partial<HolidayListQuery> = {}) {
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
            const response = await HolidaysService.getAll(query.value, controller.signal)
            holidays.value = response.data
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

    async function createHoliday(payload: HolidayDto) {
        clearErrors()

        try {
            const holiday = await HolidaysService.create(payload)
            await fetchHolidays({ page: 1 })
            return holiday
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateHoliday(id: number, payload: Partial<HolidayDto>) {
        clearErrors()

        try {
            const updated = await HolidaysService.update(id, payload)
            const idx = holidays.value.findIndex((p) => p.id === id)
            if (idx !== -1) holidays.value[idx] = updated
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

    async function deleteHoliday(id: number) {
        clearErrors()

        try {
            await HolidaysService.delete(id)
            holidays.value = holidays.value.filter((p) => p.id !== id)
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        holidays,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        query,
        fetchHolidays,
        createHoliday,
        updateHoliday,
        deleteHoliday,
    }
}
