import { ref } from 'vue'
import type { Settings, SettingUpdateDto } from '@/types'
import { SettingsService } from '@/services'

export function useSettings() {
    const settings = ref<Settings[]>([])
    const loading = ref(false)
    const validationErrors = ref<Record<string, string[]>>({})

    async function fetchSettings() {
        loading.value = true
        try {
            const response = await SettingsService.getAll()
            settings.value = response.data
        } catch (e: any) {
            if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') {
                return
            }
            validationErrors.value = { general: ['Erreur lors du chargement'] }
        } finally {
            loading.value = false
        }
    }

    async function updateSetting(id: number, payload: SettingUpdateDto) {
        const target = settings.value.find((s) => s.id === id)
        if (target) target.value = payload.value ?? ''

        try {
            await SettingsService.update(id, payload)
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                validationErrors.value = { general: ['Erreur lors de la mise à jour'] }
            }
            throw e
        }
    }

    return {
        settings,
        loading,
        fetchSettings,
        updateSetting,
        validationErrors,
    }
}
