import { ref } from 'vue'
import type { PasswordDto, UserDto } from '@/types'
import { ProfileService } from '@/services'

export function useProfile() {
    const loading = ref(false)
    const error = ref<string | null>(null)
    const validationErrors = ref<Record<string, string[]>>({})

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function updateInfos(payload: Partial<UserDto>) {
        loading.value = true
        clearErrors()

        try {
            return await ProfileService.updateInfos(payload)
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la mise à jour'
            }
            throw e
        } finally {
            loading.value = false
        }
    }

    async function updatePassword(payload: Partial<PasswordDto>) {
        loading.value = true
        clearErrors()

        try {
            return await ProfileService.updatePassword(payload)
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la mise à jour'
            }
            throw e
        } finally {
            loading.value = false
        }
    }

    return {
        loading,
        error,
        validationErrors,
        updateInfos,
        updatePassword,
    }
}
